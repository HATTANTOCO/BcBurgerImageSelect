<?php
/**
 * BcBurgerImageSelectPlugin.php
 *
 * BcBurgerImageSelectプラグインの初期化・ミドルウェア設定クラス
 *
 * @package    BcBurgerImageSelect
 * @subpackage
 * @author     HATTA <https://hattantoco.com>
 * @license    MIT License
 * @link       https://github.com/HATTANTOCO
 */
declare(strict_types=1);

namespace BcBurgerImageSelect;

use BaserCore\BcPlugin;
use BcBurgerImageSelect\Controller\Admin\CustomBurgerEditorController;
use Cake\Core\Plugin;
use Cake\Core\PluginApplicationInterface;
use Cake\Event\EventInterface;
use Cake\Event\EventManager;
use Cake\Http\MiddlewareQueue;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class BcBurgerImageSelectPlugin
 */
class BcBurgerImageSelectPlugin extends BcPlugin
{
    /**
     * プラグイン初期化処理
     *
     * @param PluginApplicationInterface $app
     * @return void
     */
    public function bootstrap(PluginApplicationInterface $app): void
    {
        parent::bootstrap($app);

        // BcBurgerEditor の img_list アクションを独自コントローラーのレスポンスへ差し替える
        EventManager::instance()->on('Controller.startup', function (EventInterface $event) {
            if (!Plugin::isLoaded('BcBurgerEditor')) {
                return;
            }

            $controller = $event->getSubject();
            $request = $controller->getRequest();

            if ($request->getParam('plugin') === 'BcBurgerEditor'
                && $request->getParam('controller') === 'BurgerEditor'
                && $request->getParam('action') === 'img_list'
            ) {
                $customController = new CustomBurgerEditorController($request, $controller->getResponse());
                $response = $customController->img_list();
                $controller->setResponse($response);
                $event->setResult($response);
                $event->stopPropagation();
            }
        });
    }

    /**
     * 描画完了後のレスポンスHTML（</body> 直前）に CSS と JS を挿入する
     *
     * @param MiddlewareQueue $middlewareQueue
     * @return MiddlewareQueue
     */
    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        $middlewareQueue->add(function (ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
            $response = $handler->handle($request);

            if (!Plugin::isLoaded('BcBurgerEditor')) {
                return $response;
            }

            // 記事編集画面（blog_posts/add|edit または pages/add|edit）の HTML レスポンスのみ対象
            $path = $request->getUri()->getPath();
            if (!preg_match('#/(blog_posts|pages)/(add|edit)#', $path)) {
                return $response;
            }

            $contentType = $response->getHeaderLine('Content-Type');
            if ($contentType !== '' && strpos($contentType, 'text/html') === false) {
                return $response;
            }

            $body = (string)$response->getBody();
            if (strpos($body, '</body>') === false || strpos($body, 'custom_image_select.js') !== false) {
                return $response;
            }

            $webroot = rtrim((string)$request->getAttribute('webroot', '/'), '/') . '/';
            $tags = '<link rel="stylesheet" href="' . $webroot . 'bc_burger_image_select/css/admin/custom_image_select.css">' . "\n"
                  . '<script src="' . $webroot . 'bc_burger_image_select/js/admin/custom_image_select.js"></script>' . "\n";

            $newBody = str_replace('</body>', $tags . '</body>', $body);
            $stream = $response->getBody();
            $stream->rewind();
            $stream->write($newBody);

            return $response->withBody($stream);
        });

        return $middlewareQueue;
    }
}
