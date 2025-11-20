<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Utility\Text;
use Cake\Http\Exception\ForbiddenException;
// use Cake\Http\Exception\NotFoundException; // keep if you end up using it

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

        $this->loadComponent('Authentication.Authentication');
        // public endpoints
        $this->Authentication->allowUnauthenticated(['index', 'view']);
    }

    /* ---------- Public ---------- */

    public function index()
    {
        // public page
        $this->Authorization->skipAuthorization();

        $N      = $this->NewsEvents;
        $q      = trim((string)$this->request->getQuery('q', ''));
        $kind   = strtolower((string)$this->request->getQuery('kind', 'all'));   // all | news | event
        $sortBy = (string)$this->request->getQuery('sort_by', 'newest');        // newest | oldest | az | za

        $query = $N->find()
            ->select(['id', 'title', 'slug', 'kind', 'created', 'image_path', 'image_alt', 'body']);

        // filter by type
        if (in_array($kind, ['news', 'event'], true)) {
            $query->where([$N->aliasField('kind') => $kind]);
        }

        // free-text search
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';
            $query->where(function ($exp) use ($like, $N) {
                return $exp->or_([
                    $N->aliasField('title') . ' LIKE' => $like,
                    $N->aliasField('body')  . ' LIKE' => $like,
                ]);
            });
        }

        // sort options (matches the dropdown in the public index template)
        switch ($sortBy) {
            case 'az':
                $query->orderAsc($N->aliasField('title'));
                break;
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

        // paginator config (needed for Paginator in the template)
        $this->paginate = $this->paginate + [
                'limit' => 9,
                'order' => [$N->aliasField('created') => 'DESC'],
            ];

        $items = $this->paginate($query);

        $this->set(compact('items'));
    }

    public function view(string $id)
    {
        $this->Authorization->skipAuthorization();

        // If it’s all digits, treat it as numeric primary key (admin manage table links)
        if (ctype_digit($id)) {
            $item = $this->NewsEvents->get((int)$id);
        } else {
            // Otherwise, look up by slug (public index + participant dashboard links)
            $item = $this->NewsEvents->find()
                ->where(['slug' => $id])
                ->firstOrFail();
        }

        $this->set(compact('item'));
    }

    /* ---------- Admin-only ---------- */

    private function requireAdmin(): void
    {
        $role = $this->request->getAttribute('identity')?->get('role');
        if ($role !== 'admin') {
            throw new ForbiddenException('Admins only.');
        }

        // we checked ourselves
        $this->Authorization->skipAuthorization();
    }

    public function manage()
    {
        $this->requireAdmin();

        $q         = trim((string)$this->request->getQuery('q', ''));
        $kind      = strtolower((string)$this->request->getQuery('kind', 'all')); // all|news|event
        $sortBy    = (string)$this->request->getQuery('sort_by', '');
        $sort      = $this->request->getQuery('sort');
        $direction = $this->request->getQuery('direction');

        $N = $this->NewsEvents;
        $query = $N->find()
            ->select(['id', 'title', 'slug', 'kind', 'created', 'image_path']);

        // filter by kind
        if (in_array($kind, ['news', 'event'], true)) {
            $query->where([$N->aliasField('kind') => $kind]);
        }

        // free-text search
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';
            $query->where(function ($exp) use ($like, $N) {
                return $exp->or([
                    $N->aliasField('title') . ' LIKE' => $like,
                    $N->aliasField('body')  . ' LIKE' => $like,
                ]);
            });
        }

        // dropdown sort (only if user didn’t click table header)
        if (!$sort && $sortBy !== '') {
            switch ($sortBy) {
                case 'name_asc':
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

        // paginator defaults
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
            // clean + auto-slug + disallow < >
            $data = $this->normaliseNewsData($this->request->getData());

            $entity = $this->NewsEvents->patchEntity($entity, $data);

            // file upload
            $uploadError = $this->processUpload($entity, $this->request->getData('image_file'));

            if (!$entity->getErrors() && $this->NewsEvents->save($entity)) {
                $this->Flash->success(__('Saved.'));
                return $this->redirect(['action' => 'manage']);
            }

            // show specific upload reason too
            $msg = __('Could not save. Please check the form for errors.');
            if ($uploadError) {
                $msg .= ' ' . $uploadError;
            }
            $this->Flash->error($msg);
        }

        $this->set(compact('entity'));
        $this->render('form');
    }

    public function edit(int $id)
    {
        $this->requireAdmin();

        $entity = $this->NewsEvents->get($id);

        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->normaliseNewsData($this->request->getData(), $entity);
            $entity = $this->NewsEvents->patchEntity($entity, $data);

            $uploadError = $this->processUpload($entity, $this->request->getData('image_file'));

            if (!$entity->getErrors() && $this->NewsEvents->save($entity)) {
                $this->Flash->success(__('Updated.'));
                return $this->redirect(['action' => 'manage']);
            }

            $msg = __('Could not update. Please check the form for errors.');
            if ($uploadError) {
                $msg .= ' ' . $uploadError;
            }
            $this->Flash->error($msg);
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
            // best-effort file delete
            if (!empty($entity->image_path)) {
                @unlink(WWW_ROOT . ltrim($entity->image_path, '/'));
            }
            $this->Flash->success(__('Deleted.'));
        } else {
            $this->Flash->error(__('Delete failed.'));
        }

        return $this->redirect(['action' => 'manage']);
    }

    /* ---------- helpers ---------- */

    /**
     * Clean up incoming data (strip angle brackets, normalise slug/kind)
     *
     * @param array $data
     * @param \App\Model\Entity\NewsEvent|null $entity
     * @return array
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

        if (isset($data['body'])) {
            // we’re treating this like the goal form (no < >)
            $data['body'] = $stripAngles((string)$data['body']);
        }

        if (isset($data['image_alt'])) {
            $data['image_alt'] = $stripAngles((string)$data['image_alt']);
        }

        // slug: either user-provided or derived from title
        if (isset($data['slug'])) {
            $raw = (string)$data['slug'];

            if ($raw === '') {
                // user left it blank → we’ll generate from title below
                unset($data['slug']);
            } else {
                // be forgiving: allow caps, spaces, underscores, punctuation
                $clean = strtolower($raw);
                $clean = str_replace([' ', '_'], '-', $clean);          // spaces/underscores → hyphens
                $clean = preg_replace('/[^a-z0-9\-]/', '', $clean);     // strip everything else
                $clean = preg_replace('/-+/', '-', $clean);             // collapse --- → -
                $clean = trim((string)$clean, '-');                     // trim leading/trailing -

                // if everything got stripped out (e.g. "!!!"), fall back to title
                if ($clean === '' && !empty($data['title'])) {
                    $clean = Text::slug(strtolower($data['title']));
                }

                $data['slug'] = $clean;
            }
        }

        if (!isset($data['slug']) && !empty($data['title'])) {
            $data['slug'] = Text::slug(strtolower($data['title']));
        }

        if (isset($data['kind'])) {
            $data['kind'] = strtolower((string)$data['kind']);
        }

        return $data;
    }

    /**
     * Handle image upload; returns a user-facing error string if failed, or null if OK.
     *
     * @param \Cake\Datasource\EntityInterface $entity
     * @param mixed $uploaded
     * @return string|null
     */
    private function processUpload($entity, $uploaded): ?string
    {
        // no file field or no upload
        if (empty($uploaded) || !is_object($uploaded)) {
            return null;
        }

        // explicitly no file selected
        if ($uploaded->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        // generic upload error
        if ($uploaded->getError() !== UPLOAD_ERR_OK) {
            $msg = __('Image upload failed.');
            $entity->setError('image_path', $msg);
            return $msg;
        }

        // validation
        $allowedMime         = ['image/jpeg', 'image/png', 'image/webp'];
        $allowedExtensions   = ['jpg', 'jpeg', 'png', 'webp'];
        $forbiddenExtensions = ['php', 'phtml', 'shtml', 'sh', 'exe', 'js', 'pl', 'cgi'];
        $maxSize             = 2 * 1024 * 1024; // 2 MB

        $clientName = $uploaded->getClientFilename() ?? '';
        $extension  = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));

        // obviously bad extension
        if (in_array($extension, $forbiddenExtensions, true)) {
            $msg = __('Invalid file extension. Only JPG, JPEG, PNG, and WEBP allowed.');
            $entity->setError('image_path', $msg);
            return $msg;
        }

        // real MIME (server-side)
        $tmpPath     = $uploaded->getStream()->getMetadata('uri');
        $finfo       = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpPath);

        if (!in_array($extension, $allowedExtensions, true)) {
            $msg = __('Invalid file extension. Only JPG, JPEG, PNG, and WEBP allowed.');
            $entity->setError('image_path', $msg);
            return $msg;
        }

        if (!in_array($detectedMime, $allowedMime, true)) {
            $msg = __('Uploaded file is not a valid image.');
            $entity->setError('image_path', $msg);
            return $msg;
        }

        if ($uploaded->getSize() > $maxSize) {
            $msg = __('Image must be under 2MB.');
            $entity->setError('image_path', $msg);
            return $msg;
        }

        // storage
        $dir = WWW_ROOT . 'img' . DS . 'news';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        // slug fallback
        $slug = $entity->slug ?: Text::slug(strtolower($entity->title ?? 'news'));

        $finalName = sprintf('%s-%s.%s', time(), $slug, $extension);
        $dest      = $dir . DS . $finalName;

        $uploaded->moveTo($dest);

        $entity->image_path = 'news/' . $finalName;

        // default alt
        if ($entity->isNew() && empty($entity->image_alt)) {
            $entity->image_alt = $entity->title;
        }

        return null; // success
    }
}
