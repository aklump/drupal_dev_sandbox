<?php
declare(strict_types=1);

namespace Drupal\dev_sandbox\EventSubscriber;

use Drupal;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class Sandbox implements EventSubscriberInterface {

  private const ACCESS_PERMISSION = 'access developer sandbox';

  /**
   * @var \Symfony\Component\HttpFoundation\Request
   */
  private Request $request;

  private array $comments = [];

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $events = [];

    // Best practice; use class_exists().
    // @link https://www.drupal.org/project/drupal/issues/2825358
    if (class_exists(KernelEvents::CLASS)) {
      $events[KernelEvents::CONTROLLER][] = ['handleSandbox', 100];
    }

    return $events;
  }

  /**
   * Handle rerouting to the sandbox file.
   *
   * @param ViewEvent $event
   *   A new event instance.
   */
  public function handleSandbox(ControllerEvent $event) {
    $this->request = $event->getRequest();
    if (!$this->isSandboxEnabled()
      || !Drupal::currentUser()->hasPermission(self::ACCESS_PERMISSION)) {
      return;
    }

    $this->comments = [];
    $this->comments[] = "<!-- DEV SANDBOX DEBUG -->";

    // Handle ?theme={theme_name}
    $theme_name = $this->getSandboxTheme();
    if ($theme_name) {
      $this->trySetTheme($theme_name);
    }
    else {
      $theme_name = \Drupal::theme()->getActiveTheme()->getName();
    }
    $this->comments[] = "<!-- THEME '$theme_name' -->";

    $sandbox_filepath = $this->getSandboxPath();
    $this->comments[] = "<!-- BEGIN OUTPUT from '$sandbox_filepath' -->";

    ob_start();
    $result = $this->tryRequireSandbox($sandbox_filepath);
    $sandbox_output = ob_get_clean();

    // "Require returned nothing" usually means it returned int(1).
    if ($result === 1 || $result === NULL) {
      echo implode(PHP_EOL, $this->comments) . PHP_EOL;
      echo $sandbox_output;
      exit;
    }

    // If the sandbox returned a controller/result, don't emit buffered output.
    $event->stopPropagation();
    $event->setController(fn() => $result);

    return $result;
  }

  private function isSandboxEnabled(): bool {
    return (bool) $this->getRequestParam('sb');
  }

  private function getSandboxTheme(): string {
    return (string) $this->getRequestParam('theme');
  }

  /**
   * Reads a parameter the way the removed Request::get() used to.
   *
   * Request::get() was deprecated in Symfony 7.4 and removed in Symfony 8;
   * this replicates its precedence (route attributes, then query string,
   * then request body) using the still-supported ParameterBag properties.
   *
   * @param string $key
   *   The parameter name to look up.
   *
   * @return mixed
   *   The parameter value, or NULL if not present in any bag.
   */
  private function getRequestParam(string $key) {
    if ($this->request->attributes->has($key)) {
      return $this->request->attributes->get($key);
    }
    if ($this->request->query->has($key)) {
      return $this->request->query->all()[$key];
    }
    if ($this->request->request->has($key)) {
      return $this->request->request->all()[$key];
    }

    return NULL;
  }

  private function trySetTheme(string $theme_name): void {
    // We call this because it will throw an exception on invalid theme.
    Drupal::service('theme_handler')->getTheme($theme_name);
    $active_theme = Drupal::service('theme.initialization')
      ->initTheme($theme_name);
    Drupal::theme()->setActiveTheme($active_theme);
    $this->comments[] = "<!-- ACTIVE THEME is '$theme_name' -->";
  }

  public function getSandboxPath(): string {
    return dirname(Drupal::root()) . '/dev_sandbox.inc';
  }

  /**
   * Requires the sandbox file
   *
   * @param string $filepath The path of the file to be required.
   *
   * @throws \InvalidArgumentException If the file does not exist.
   */
  private function tryRequireSandbox(string $filepath) {
    // https://drupal.stackexchange.com/questions/295114/why-does-include-call-publicstreamstream-set-option#comment372274_295116
    /** @var \Drupal\Core\File\FileSystemInterface $filesystem */
    $filesystem = Drupal::service('file_system');
    $realpath = $filesystem->realpath($filepath);
    if (!$realpath || !file_exists($realpath)) {
      throw new \InvalidArgumentException(sprintf('Sandbox file %s does not exist.', $filepath));
    }

    return require $realpath;
  }

}
