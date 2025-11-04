<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Routing\Router;
use Cake\Utility\Text;
use Cake\Http\Exception\ForbiddenException;

class NewsEventsController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Authentication.Authentication');
        $this->Authentication->allowUnauthenticated(['index', 'view']);
    }

    /* ---------- Public ---------- */

    public function index()
    {
        $this->Authorization->skipAuthorization();

        $items = $this->NewsEvents->find()
            ->select(['id','title','slug','kind','created','image_path','image_alt','body'])
            ->order(['created' => 'DESC'])
            ->limit(30)
            ->all();

        $this->set(compact('items'));
    }

    public function view(int $id)
    {
        $this->Authorization->skipAuthorization();
        $item = $this->NewsEvents->get($id);
        $this->set(compact('item'));
    }

    private function requireAdmin(): void
    {
        $role = $this->request->getAttribute('identity')?->get('role');
        if ($role !== 'admin') {
            throw new ForbiddenException('Admins only.');
        }
        $this->Authorization->skipAuthorization();
    }

    public function manage()
    {
        $this->requireAdmin();

        $q         = trim((string)$this->request->getQuery('q', ''));
        $kind      = strtolower((string)$this->request->getQuery('kind', 'all'));
        $sortBy    = (string)$this->request->getQuery('sort_by', '');
        $sort      = $this->request->getQuery('sort');
        $direction = $this->request->getQuery('direction');

        $N = $this->NewsEvents;
        $query = $N->find()
            ->select(['id', 'title', 'slug', 'kind', 'created', 'image_path']);

        if (in_array($kind, ['news', 'event'], true)) {
            $query->where([$N->aliasField('kind') => $kind]);
        }

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';
            $query->where(function ($exp) use ($like, $N) {
                return $exp->or([
                    $N->aliasField('title') . ' LIKE' => $like,
                    $N->aliasField('body')  . ' LIKE' => $like,
                ]);
            });
        }

        if (!$sort && $sortBy !== '') {
            switch ($sortBy) {
                case 'az':
                case 'name_asc':
                    $query->orderAsc($N->aliasField('title'));
                    break;
                case 'za':
                case 'name_desc':
                    $query->orderDesc($N->aliasField('title'));
                    break;
                case 'oldest':
                    $query->orderAsc($N->aliasField('created'));
                    break;
                case 'newest':
                default:
                    $query->orderDesc($N->aliasField('created'));
                    break;
            }
        }

        $this->paginate = $this->paginate + [
                'limit' => 10,
                'order' => [$N->aliasField('created') => 'DESC'],
            ];

        $items = $this->paginate($query);

        $this->set(compact('items', 'q', 'kind', 'sortBy'));
        $this->render('manage');
    }

    public function add()
    {
        $this->requireAdmin();

        $entity = $this->NewsEvents->newEmptyEntity();
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $data = $this->normaliseNewsData($data);

            $entity = $this->NewsEvents->patchEntity($entity, $data);

            $this->processUpload($entity, $this->request->getData('image_file'));

            if (!$entity->getErrors() && $this->NewsEvents->save($entity)) {
                $this->Flash->success(__('Saved.'));
                return $this->redirect(['action' => 'manage']);
            }
            $this->Flash->error(__('Could not save. Please check errors.'));
        }

        $this->set(compact('entity'));
        $this->render('form');
    }

    public function edit(int $id)
    {
        $this->requireAdmin();

        $entity = $this->NewsEvents->get($id);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $data = $this->normaliseNewsData($data, $entity);

            $entity = $this->NewsEvents->patchEntity($entity, $data);

            $this->processUpload($entity, $this->request->getData('image_file'));

            if (!$entity->getErrors() && $this->NewsEvents->save($entity)) {
                $this->Flash->success(__('Updated.'));
                return $this->redirect(['action' => 'manage']);
            }
            $this->Flash->error(__('Could not update.'));
        }

        $this->set(compact('entity'));
        $this->render('form');
    }

    public function delete(int $id)
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post', 'delete']);

        $entity = $this->NewsEvents->get($id);
        if ($this->NewsEvents->delete($entity)) {
            if (!empty($entity->image_path)) {
                @unlink(WWW_ROOT . ltrim($entity->image_path, '/'));
            }
            $this->Flash->success(__('Deleted.'));
        } else {
            $this->Flash->error(__('Delete failed.'));
        }

        return $this->redirect(['action' => 'manage']);
    }

    /**
     * Strip < and > from texty fields and normalise slug
     */
    private function normaliseNewsData(array $data, $entity = null): array
    {
        $stripAngles = function (?string $v): ?string {
            if ($v === null) {
                return null;
            }
            return str_replace(['<', '>'], '', trim($v));
        };

        if (isset($data['title'])) {
            $data['title'] = $stripAngles((string)$data['title']);
        }

        if (!empty($data['slug'])) {
            // user gave a slug – clean it to the expected pattern
            $clean = strtolower((string)$data['slug']);
            $clean = str_replace(' ', '-', $clean);
            $clean = preg_replace('/[^a-z0-9\-]/', '', $clean);
            $clean = preg_replace('/-+/', '-', $clean);
            $data['slug'] = trim($clean, '-');
        } elseif (!empty($data['title'])) {
            // auto-generate from title
            $data['slug'] = Text::slug(strtolower($data['title']));
        }

        if (isset($data['body'])) {
            // body is still plain text textarea, block angles here too
            $data['body'] = $stripAngles((string)$data['body']);
        }

        if (isset($data['image_alt'])) {
            $data['image_alt'] = $stripAngles((string)$data['image_alt']);
        }

        // kind should be lowercase 'news'|'event'
        if (isset($data['kind'])) {
            $data['kind'] = strtolower((string)$data['kind']);
        }

        return $data;
    }

    /**
     * Image upload: same as before, just keeps errors on the entity
     */
    private function processUpload($entity, $uploaded): void
    {
        if (empty($uploaded) || !is_object($uploaded)) {
            return;
        }

        if ($uploaded->getError() === UPLOAD_ERR_NO_FILE) {
            return;
        }

        if ($uploaded->getError() !== UPLOAD_ERR_OK) {
            $entity->setError('image_path', __('Image upload failed.'));
            return;
        }

        $allowedMime       = ['image/jpeg', 'image/png', 'image/webp'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $forbiddenExtensions = ['php', 'phtml', 'shtml', 'sh', 'exe', 'js', 'pl', 'cgi'];
        $maxSize = 2 * 1024 * 1024; // 2 MB

        $clientName = $uploaded->getClientFilename() ?? '';
        $extension  = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));

        if (in_array($extension, $forbiddenExtensions, true)) {
            $entity->setError('image_path', __('Invalid file extension. Only JPG, JPEG, PNG, and WEBP allowed.'));
            return;
        }

        $tmpPath = $uploaded->getStream()->getMetadata('uri');
        $finfo   = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpPath);

        if (!in_array($extension, $allowedExtensions, true)) {
            $entity->setError('image_path', __('Invalid file extension. Only JPG, JPEG, PNG, and WEBP allowed.'));
            return;
        }

        if (!in_array($detectedMime, $allowedMime, true)) {
            $entity->setError('image_path', __('Uploaded file is not a valid image.'));
            return;
        }

        if ($uploaded->getSize() > $maxSize) {
            $entity->setError('image_path', __('Image must be under 2MB.'));
            return;
        }

        $dir = WWW_ROOT . 'img' . DS . 'news';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $slug = $entity->slug ?: Text::slug(strtolower($entity->title ?? 'news'));

        $finalName = sprintf('%s-%s.%s', time(), $slug, $extension);
        $dest      = $dir . DS . $finalName;

        $uploaded->moveTo($dest);

        $entity->image_path = 'news/' . $finalName;

        if ($entity->isNew() && empty($entity->image_alt)) {
            $entity->image_alt = $entity->title;
        }
    }
}
