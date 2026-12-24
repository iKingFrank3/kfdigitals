<?php

namespace App\Controllers\Account;

/**
 * /account/blog — posts CRUD + blog settings.
 * Gated by the manifest's blog feature. Posts render through the site's
 * /api/blog endpoint → blog_posts rows keyed by user_id.
 */
class BlogController extends AccountBase
{
    /** GET /account/blog */
    public function index()
    {
        if (($err = $this->requireFeature('blog')) !== null) {
            return $err;
        }
        return $this->response->setBody($this->accountView('blog', [
            'posts'    => $this->posts(),
            'settings' => $this->settings(),
            'editId'   => (int) $this->request->getGet('edit'),
        ], 'blog', 'Blog | KF Digitals'));
    }

    /** POST /account/blog/save — {id?, title, slug?, excerpt, content, status, featured_image} */
    public function save()
    {
        if (($err = $this->requireFeature('blog')) !== null) {
            return $err;
        }
        $id      = (int) $this->request->getPost('id');
        $title   = mb_substr(trim((string) $this->request->getPost('title')), 0, 255);
        $content = (string) $this->request->getPost('content');
        $excerpt = mb_substr(trim((string) $this->request->getPost('excerpt')), 0, 500);
        $status  = $this->request->getPost('status') === 'published' ? 'published' : 'draft';
        $image   = mb_substr(trim((string) $this->request->getPost('featured_image')), 0, 500);
        if ($title === '') {
            return $this->bad('Title required', 422);
        }
        if (mb_strlen($content) > 100000) {
            return $this->bad('Post too long', 422);
        }

        $slug = $this->uniqueSlug((string) $this->request->getPost('slug') ?: $title, $id);
        $row  = [
            'title'          => $title,
            'slug'           => $slug,
            'excerpt'        => $excerpt !== '' ? $excerpt : null,
            'content'        => $content,
            'featured_image' => $image !== '' ? $image : null,
            'status'         => $status,
        ];

        if ($id > 0) {
            $post = $this->ownPost($id);
            if (! $post) {
                return $this->bad('Not found', 404);
            }
            if ($status === 'published' && empty($post['published_at'])) {
                $row['published_at'] = date('Y-m-d H:i:s');
            }
            $this->db->table('blog_posts')->where('id', $id)->update($row);
        } else {
            $row['user_id'] = (int) $this->user['id'];
            if ($status === 'published') {
                $row['published_at'] = date('Y-m-d H:i:s');
            }
            $this->db->table('blog_posts')->insert($row);
            $id = (int) $this->db->insertID();
        }
        return $this->ok(['id' => $id, 'slug' => $slug]);
    }

    /** POST /account/blog/delete — {id} */
    public function delete()
    {
        if (($err = $this->requireFeature('blog')) !== null) {
            return $err;
        }
        $id = (int) $this->request->getPost('id');
        if (! $this->ownPost($id)) {
            return $this->bad('Not found', 404);
        }
        $this->db->table('blog_posts')->where('id', $id)->delete();
        return $this->ok();
    }

    /** POST /account/blog/settings — {blog_name, blog_description} */
    public function saveSettings()
    {
        if (($err = $this->requireFeature('blog')) !== null) {
            return $err;
        }
        $row = [
            'blog_name'        => mb_substr(trim((string) $this->request->getPost('blog_name')), 0, 255) ?: null,
            'blog_description' => mb_substr(trim((string) $this->request->getPost('blog_description')), 0, 1000) ?: null,
        ];
        $existing = $this->db->table('blog_settings')->where('user_id', (int) $this->user['id'])->get()->getRowArray();
        if ($existing) {
            $this->db->table('blog_settings')->where('user_id', (int) $this->user['id'])->update($row);
        } else {
            $row['user_id'] = (int) $this->user['id'];
            $this->db->table('blog_settings')->insert($row);
        }
        return $this->ok(['message' => 'Blog settings saved']);
    }

    /** POST /account/blog/upload — featured image. */
    public function upload()
    {
        if (($err = $this->requireFeature('blog')) !== null) {
            return $err;
        }
        try {
            $url = (new \App\Services\UploadService())->storeDraftImage(
                $this->request->getFile('image'),
                'a' . (int) $this->user['id']
            );
        } catch (\Throwable $e) {
            return $this->bad($e->getMessage(), 422);
        }
        $this->recordUploadRights();
        return $this->ok(['url' => $url]);
    }

    // ------------------------------------------------------------ helpers --

    private function posts(): array
    {
        try {
            return $this->db->table('blog_posts')
                ->where('user_id', (int) $this->user['id'])
                ->orderBy('id', 'DESC')->get(200)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }

    private function settings(): array
    {
        try {
            return $this->db->table('blog_settings')
                ->where('user_id', (int) $this->user['id'])->get()->getRowArray() ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function ownPost(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = $this->db->table('blog_posts')->where('id', $id)->get()->getRowArray();
        return $row && (int) $row['user_id'] === (int) $this->user['id'] ? $row : null;
    }

    private function uniqueSlug(string $seed, int $excludeId): string
    {
        $base = preg_replace('/[^a-z0-9]+/', '-', strtolower($seed));
        $base = trim($base, '-') ?: 'post';
        $slug = $base;
        $i    = 2;
        while (true) {
            $q = $this->db->table('blog_posts')
                ->where('user_id', (int) $this->user['id'])->where('slug', $slug);
            if ($excludeId > 0) {
                $q->where('id !=', $excludeId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
