<?php
/**
 * CustomBurgerEditorController.php
 *
 * BurgerEditor画像選択ダイアログの一覧取得（ソート・表示件数変更対応）コントローラー
 *
 * @package    BcBurgerImageSelect
 * @subpackage Controller\Admin
 * @author     HATTA <https://hattantoco.com>
 * @license    MIT License
 * @link       https://github.com/HATTANTOCO
 */
declare(strict_types=1);

namespace BcBurgerImageSelect\Controller\Admin;

use BcBurgerEditor\Controller\Admin\BurgerEditorController;
use BcBurgerEditor\Lib\BurgerEditorUtil;
use BcBurgerEditor\Service\BurgerEditorService;
use Cake\Http\Response;
use Cake\Utility\Hash;

class CustomBurgerEditorController extends BurgerEditorController
{
    /**
     * アップロード画像一覧取得（ソート・表示件数変更対応）
     *
     * @return Response
     */
    public function img_list(): Response
    {
        // 重要：画像フォルダのパスを初期化する
        $this->BurgerEditorService->setupSavePath();

        $query = $this->getRequest()->getQueryParams();
        $searchWord = empty($query['word']) ? null : $query['word'];
        $targetPage = empty($query['page']) ? null : $query['page'];
        $selectedFilePath = empty($query['selected']) ? null : $query['selected'];

        // 表示件数（limit）
        $limit = $this->imageListPerPage;
        if (!empty($query['limit']) && is_numeric($query['limit'])) {
            $reqLimit = (int)$query['limit'];
            if ($reqLimit > 0 && $reqLimit <= 200) {
                $limit = $reqLimit;
            }
        }

        // ソート項目・向き
        $allowedSorts = ['fileId', 'name', 'filetime', 'size'];
        $sort = (!empty($query['sort']) && in_array($query['sort'], $allowedSorts, true))
            ? $query['sort']
            : 'fileId';
        $direction = (!empty($query['direction']) && strtolower($query['direction']) === 'asc')
            ? 'asc'
            : 'desc';

        $pageList = $this->getCustomFormatedImageList(
            $searchWord,
            $targetPage,
            $selectedFilePath,
            $limit,
            $sort,
            $direction
        );

        $result = [
            'error' => false,
            'data' => $pageList['data'],
            'pagination' => $pageList['pagination'],
        ];

        return $this->getResponse()
            ->withType('application/json')
            ->withCharset('UTF-8')
            ->withStringBody((string)json_encode($result));
    }

    /**
     * JSON変換用画像ファイルリストを取得する（ソート対応）
     */
    protected function getCustomFormatedImageList(
        ?string $searchWord = null,
        $targetPage = null,
        ?string $selectedFilePath = null,
        int $pageNum = 10,
        string $sort = 'fileId',
        string $direction = 'desc'
    ): array {
        $fileList = [];
        $imageFileList = $this->BurgerEditorService->getImageList();
        $selectedFileId = null;

        foreach ($imageFileList as $filePath) {
            preg_match("/^(\d+)__/", BurgerEditorUtil::mb_basename($filePath), $matches);
            $fileId = $matches[1] ?? '';
            $filename = preg_replace("/^\d+__/", "", BurgerEditorUtil::mb_basename($filePath));
            $basename = BurgerEditorUtil::getFileNameNoExtension($filename);
            $ext = BurgerEditorUtil::getExtension($filePath);
            $orgImage = 0;
            $smallImage = 0;

            if ($filename !== BurgerEditorUtil::mb_basename($filePath)) {
                $filename = BurgerEditorUtil::b64d($basename) . "." . $ext;

                if (file_exists($this->BurgerEditorService->getImageFileBaseDir() . $fileId . '__' . $basename . '__org.' . $ext)) {
                    $orgImage = h($this->BurgerEditorService->getImageFileBaseURL() . $fileId . '__' . $basename . '__org.' . $ext);
                }
                if (file_exists($this->BurgerEditorService->getImageFileBaseDir() . $fileId . '__' . $basename . '__small.' . $ext)) {
                    $smallImage = h($this->BurgerEditorService->getImageFileBaseURL() . $fileId . '__' . $basename . '__small.' . $ext);
                }
            }

            if (file_exists($filePath)) {
                if ($searchWord === null || (strpos((string)$fileId, (string)$searchWord) !== false || strpos($filename, (string)$searchWord) !== false)) {
                    $mtime = filemtime($filePath);
                    $fileList[] = [
                        'url' => h($this->BurgerEditorService->getImageFileBaseURL() . BurgerEditorUtil::mb_basename($filePath)),
                        'fileId' => (int)$fileId,
                        'name' => h(mb_convert_encoding($filename, 'UTF-8', 'UTF-8')),
                        'filetime' => date('Y/m/d H:i', $mtime ?: 0),
                        '_timestamp' => $mtime ?: 0,
                        'size' => (int)filesize($filePath),
                        'original' => $orgImage,
                        'thumb' => $smallImage,
                    ];

                    if ($selectedFilePath && BurgerEditorUtil::mb_basename($filePath) === BurgerEditorUtil::mb_basename($selectedFilePath)) {
                        $selectedFileId = (int)$fileId;
                    }
                }
            }
        }

        // 指定されたキーと向きで全件ソート（「画像無し」を先頭に追加する前に実行）
        $sortKey = ($sort === 'filetime') ? '_timestamp' : $sort;
        $sortType = in_array($sort, ['fileId', 'size', 'filetime'], true) ? 'numeric' : 'string';
        $fileList = Hash::sort($fileList, '{n}.' . $sortKey, strtoupper($direction), $sortType);

        foreach ($fileList as &$item) {
            unset($item['_timestamp']);
            $item['fileId'] = (string)$item['fileId'];
        }
        unset($item);

        $webroot = $this->getRequest()->getAttribute('webroot');

        // 「画像無し」を先頭へ追加
        array_unshift(
            $fileList,
            [
                'url' => $webroot . 'files/bgeditor/bg-noimage.gif',
                'fileId' => '',
                'name' => '画像無し',
                'filetime' => '',
                'size' => 0,
                'original' => 0,
                'thumb' => 0,
            ]
        );

        return BurgerEditorService::getFileListWithPagination($fileList, $targetPage, $selectedFileId, $pageNum);
    }
}
