<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Routing\Router;
use Cake\Utility\Text;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;

/**
 * NewsEvents Controller
 *
 * @property \App\Model\Table\NewsEventsTable $NewsEvents
 * @property \Authorization\Controller\Component\AuthorizationComponent $Authorization
 */
class NewsEventsController extends AppController
{
    /**
     * Initialize controller
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
//        $this->loadModel('NewsEvents');
        $this->loadComponent('Authentication.Authentication');
        $this->Authentication->allowUnauthenticated(['index','view']);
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

    public function view(string $slug)
    {
        $this->Authorization->skipAuthorization();
        $item = $this->NewsEvents->find()
            ->where(['slug' => $slug])
            ->firstOrFail();

        $this->set(compact('item'));
    }

    /* ---------- Admin-only ---------- */

    private function requireAdmin(): void
    {
        $role = $this->request->getAttribute('identity')?->get('role');
        if ($role !== 'admin') throw new ForbiddenException('Admins only.');

        $this->Authorization->skipAuthorization();
    }

    public function manage()
    {
        $this->requireAdmin();

        // Mirror Accounts controller query params
        $q = trim((string)$this->request->getQuery('q', ''));
        $kind = strtolower((string)$this->request->getQuery('kind', 'all')); // all|news|event
        $sortBy = (string)$this->request->getQuery('sort_by', '');            // dropdown
        $sort = $this->request->getQuery('sort');                           // paginator headers
        $direction = $this->request->getQuery('direction');

        $N = $this->NewsEvents;
        $query = $N->find()
            ->select(['id', 'title', 'slug', 'kind', 'created', 'image_path']);

        // Filter by kind (popover)
        if (in_array($kind, ['news', 'event'], true)) {
            $query->where([$N->aliasField('kind') => $kind]);
        }

        // Free-text search (title/body)
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';
            $query->where(function ($exp) use ($like, $N) {
                return $exp->or([
                    $N->aliasField('title') . ' LIKE' => $like,
                    $N->aliasField('body')  . ' LIKE' => $like,
                ]);
            });
        }


        // If user did NOT click table headers, apply dropdown sort_by
        if (!$sort && $sortBy !== '') {
            switch ($sortBy) {
                case 'name_asc':  // compatibility with Accounts naming, if you reuse UI
                case 'az':
                    $query->orderAsc($N->aliasField('title'));
                    break;
                case 'name_desc':
                case 'za':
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

        // Default pagination (like Accounts)
        $this->paginate = $this->paginate + [
                'limit' => 10,
                'order' => [$N->aliasField('created') => 'DESC'],
            ];

        $items = $this->paginate($query);

        $this->set(compact('items', 'q', 'kind', 'sortBy'));

        // use your manage template
        $this->render('manage');
    }

    public function add()
    {
        $this->requireAdmin();

        $entity = $this->NewsEvents->newEmptyEntity();
        if ($this->request->is('post')) {
            $data = $this->request->getData();

            // Auto slug if empty
            if (empty($data['slug']) && !empty($data['title'])) {
                $data['slug'] = Text::slug(strtolower($data['title']));
            }

            $entity = $this->NewsEvents->patchEntity($entity, $data);

            // Handle image upload
            $this->processUpload($entity, $this->request->getData('image_file'));

            if (!$entity->getErrors() && $this->NewsEvents->save($entity)) {
                $this->Flash->success('Saved.');
                return $this->redirect(['action' => 'manage']);
            }
            $this->Flash->error('Could not save. Please check errors.');
        }
        $this->set(compact('entity'));
        $this->render('form');
    }

    public function edit(int $id)
    {
        $this->requireAdmin();

        $entity = $this->NewsEvents->get($id);
        if ($this->request->is(['post','put','patch'])) {
            $data = $this->request->getData();
            if (empty($data['slug']) && !empty($data['title'])) {
                $data['slug'] = Text::slug(strtolower($data['title']));
            }

            $entity = $this->NewsEvents->patchEntity($entity, $data);

            $this->processUpload($entity, $this->request->getData('image_file'));

            if (!$entity->getErrors() && $this->NewsEvents->save($entity)) {
                $this->Flash->success('Updated.');
                return $this->redirect(['action' => 'manage']);
            }
            $this->Flash->error('Could not update.');
        }
        $this->set(compact('entity'));
        $this->render('form');
    }

    public function delete(int $id)
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post','delete']);
        $entity = $this->NewsEvents->get($id);
        if ($this->NewsEvents->delete($entity)) {
            // best-effort: remove file
            if (!empty($entity->image_path)) {
                @unlink(WWW_ROOT . ltrim($entity->image_path, '/'));
            }
            $this->Flash->success('Deleted.');
        } else {
            $this->Flash->error('Delete failed.');
        }
        return $this->redirect(['action' => 'manage']);
    }

    /* ---------- Upload helper ---------- */

    private function processUpload($entity, $uploaded)
    {
        if (empty($uploaded) || !is_object($uploaded)) return;

        if ($uploaded->getError() === UPLOAD_ERR_NO_FILE) return;

        if ($uploaded->getError() !== UPLOAD_ERR_OK) {
            $entity->setError('image_path', 'Upload failed.');
            return;
        }

        // Validate mime + ext
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];
        $mime = $uploaded->getClientMediaType();
        if (!isset($allowed[$mime])) {
            $entity->setError('image_path', 'Unsupported image type.');
            return;
        }

        $slug = $entity->slug ?: Text::slug(strtolower($entity->title ?? 'news'));
        $ext  = $allowed[$mime];
        // in NewsEventsController::processUpload()
        $dir   = WWW_ROOT . 'img' . DS . 'news';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);

        $fname = sprintf('%s-%s.%s', time(), $slug, $ext);
        $dest  = $dir . DS . $fname;

        $uploaded->moveTo($dest);

// store path relative to webroot/img
        $entity->image_path = 'news/' . $fname;

        // Optional: keep previous alt text; user can change via form
        if ($entity->isNew() && empty($entity->image_alt)) {
            $entity->image_alt = $entity->title;
        }
    }
}
