<?php
require_once('global/config.php');
/** Blog listing. Search and categories operate on published posts only. */
require_once __DIR__ . '/v4/includes/functions.php';

$page = 'blog';
$page_title = 'Blog | ' . SITE_NAME;
$base = base_path();

// --- Data fetching from the old schema (DOA_BLOGS) but mapped to v4 design ---
$posts = [];
try {
    // Use the old database table, but normalise field names to match v4 expectations
    $blog_data = $db->Execute("SELECT * FROM DOA_BLOGS WHERE STATUS = 2 AND ACTIVE = 1 ORDER BY PUBLISHED_AT DESC");
    while (!$blog_data->EOF) {
        $posts[] = [
            'slug'         => $blog_data->fields['SLUG'],
            'title'        => $blog_data->fields['TITLE'],
            'excerpt'      => $blog_data->fields['EXCERPT'],
            'cover_image'  => $blog_data->fields['FEATURED_IMAGE_URL'] ?? '',
            'author'       => '', // old schema has no author field – fallback empty
            'category'     => $blog_data->fields['CATEGORY'] ?? '',
            'published_at' => $blog_data->fields['PUBLISHED_AT'] ?? null,
        ];
        $blog_data->MoveNext();
    }
} catch (Throwable $ex) {
    error_log('blog list failed: ' . $ex->getMessage());
}

// --- Search and category filtering (same as v4 design) ---
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$category = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';

$categories = [];
foreach ($posts as $post) {
    if ($post['category'] !== '') {
        $categories[$post['category']] = ($categories[$post['category']] ?? 0) + 1;
    }
}

$total = count($posts);
$posts = array_values(array_filter($posts, function ($p) use ($query, $category) {
    return ($category === '' || $p['category'] === $category)
        && ($query === '' || stripos($p['title'] . ' ' . $p['excerpt'], $query) !== false);
}));

include __DIR__ . '/v4/includes/header.php';
?>
<section class="blog-hero">
    <div class="blog-hero-inner">
        <div>
            <span class="eyebrow">The DOable Blog</span>
            <h1>Ideas to help your<br><span>business grow.</span></h1>
        </div>
        <p>Practical insights on scheduling, marketing, payments, and running a class-based business.</p>
    </div>

    <div class="blog-controls">
        <nav class="blog-filters" aria-label="Blog categories">
            <a href="<?= $base ?>/blog.php?<?= e(http_build_query(['q' => $query])) ?>" class="<?= $category === '' ? 'active' : '' ?>">All posts <?= $total ?></a>
            <?php foreach ($categories as $cat => $count): ?>
                <a href="<?= $base ?>/blog.php?<?= e(http_build_query(['category' => $cat, 'q' => $query])) ?>" class="<?= $category === $cat ? 'active' : '' ?>"><?= e($cat) ?> <?= $count ?></a>
            <?php endforeach; ?>
        </nav>
        <form class="blog-search" method="GET">
            <label for="blog-query" class="sr-only">Search posts</label>
            <input id="blog-query" name="q" type="search" value="<?= e($query) ?>" placeholder="Search posts">
            <?php if ($category !== ''): ?>
                <input type="hidden" name="category" value="<?= e($category) ?>">
            <?php endif; ?>
            <button type="submit">Search</button>
        </form>
    </div>
</section>

<section class="blog-section">
    <div class="blog-posts">
        <?php if (!$posts): ?>
            <div class="blog-empty">
                <h2>No posts found</h2>
                <p>Try a different search or category.</p>
                <a class="btn-premium mt-6" href="blog.php">View all posts</a>
            </div>
        <?php endif; ?>

        <?php foreach ($posts as $i => $post):
            $url = $base . '/v4/blog-post.php?slug=' . urlencode($post['slug']);
        ?>
            <article class="blog-card <?= $i === 0 ? 'featured' : '' ?>">
                <a href="<?= e($url) ?>" class="blog-cover" aria-label="<?= e($post['title']) ?>">
                    <?php if (!empty($post['cover_image']) && file_exists($post['cover_image'])): ?>
                        <img src="<?= e($post['cover_image']) ?>" alt="<?= e($post['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <img class="placeholder-logo" src="<?= $base ?>/v4/assets/images/doable-logo.png" alt="DOable">
                    <?php endif; ?>
                </a>
                <div class="blog-copy">
                    <div class="blog-meta"><?= e($post['category']) ?></div>
                    <h2><a href="<?= e($url) ?>"><?= e($post['title']) ?></a></h2>
                    <p><?= e($post['excerpt']) ?></p>
                    <div class="blog-meta">
                        <?= e($post['author']) ?>
                        <?php if (!empty($post['published_at'])): ?>
                            · <?= e(date('F j, Y', strtotime($post['published_at']))) ?>
                        <?php endif; ?>
                    </div>
                    <a href="<?= e($url) ?>">Read more →</a>
                </div>
            </article>
        <?php endforeach; ?>

        <aside class="blog-promo">
            <span class="text-brand text-sm">See DOable in action</span>
            <h2>Put these ideas to work in your business.</h2>
            <p>Choose an available time on our scheduling calendar.</p>
            <a href="https://calendly.com/robert-doable/30min" class="btn-premium">Schedule a Walkthrough</a>
            <a href="https://youtu.be/ZF4vGOAxUjw" target="_blank" rel="noopener noreferrer">Watch Overview →</a>
        </aside>
    </div>
</section>

<?php include __DIR__ . '/v4/includes/footer.php'; ?>