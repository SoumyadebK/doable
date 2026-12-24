<?php

/** Public single blog post by ?slug=. Uses DOA_BLOGS content in v4 design. */
require_once __DIR__ . '/global/config.php';           // Legacy DB connection ($db)
require_once __DIR__ . '/v4/includes/functions.php';   // v4 helpers (base_path, e, etc.)
$base = base_path();

$slug = trim($_GET['slug'] ?? '');
$post = null;
$pk_blog = null;

if ($slug !== '') {
  $safe_slug = addslashes($slug);
  // Match slug (and fallback to case-insensitive match if needed)
  $blog_data = $db->Execute("SELECT * FROM DOA_BLOGS WHERE SLUG = '{$safe_slug}' AND STATUS = 2 AND ACTIVE = 1 LIMIT 1");

  if ($blog_data && !$blog_data->EOF) {
    $pk_blog = $blog_data->fields['PK_BLOG'];
    $post = [
      'slug'         => $blog_data->fields['SLUG'],
      'title'        => $blog_data->fields['TITLE'],
      'excerpt'      => $blog_data->fields['EXCERPT'] ?? '',
      'cover_image'  => $blog_data->fields['FEATURED_IMAGE_URL'] ?? '',
      'author'       => $blog_data->fields['AUTHOR_NAME'] ?? 'DOable Team',
      'category'     => $blog_data->fields['CATEGORY'] ?? '',
      'published_at' => $blog_data->fields['PUBLISHED_AT'] ?? null,
      'content'      => $blog_data->fields['CONTENT'] ?? '',
      'tags'         => $blog_data->fields['TAGS'] ?? '',
    ];
  }
}

if (!$post) {
  http_response_code(404);
  $page_title = 'Post not found | ' . SITE_NAME;
  include __DIR__ . '/v4/includes/header.php';
  echo '<section class="pt-56 pb-24 text-center px-4"><h1 class="text-3xl font-bold text-gray-900 mb-4">Post not found</h1>'
    . '<p class="text-gray-600 mb-6">That article may have moved or is no longer available.</p>'
    . '<a href="' . $base . '/blog.php" class="btn-premium">Back to the blog</a></section>';
  include __DIR__ . '/v4/includes/footer.php';
  exit;
}

// --- Handle comment submission ---
if (!empty($_POST['COMMENT'])) {
  $insert_date = [
    'PARENT_COMMENT_ID' => (int)($_POST['PARENT_COMMENT_ID'] ?? 0),
    'COMMENTER_NAME'    => trim($_POST['COMMENTER_NAME'] ?? ''),
    'COMMENTER_EMAIL'   => trim($_POST['COMMENTER_EMAIL'] ?? ''),
    'COMMENT'           => trim($_POST['COMMENT'] ?? ''),
    'PK_BLOG'           => $pk_blog,
    'STATUS'            => 0,
    'ACTIVE'            => 1,
    'CREATED_ON'        => date('Y-m-d H:i:s'),
  ];
  if ($insert_date['COMMENTER_NAME'] && $insert_date['COMMENTER_EMAIL'] && $insert_date['COMMENT']) {
    db_perform('DOA_BLOG_COMMENTS', $insert_date, 'insert');
  }
  header('Location: ' . $base . '/blog-post.php?slug=' . urlencode($slug));
  exit;
}

// --- Fetch comments ---
$comments = [];
$comment_replies = [];
$comment_stmt = $db->Execute("SELECT * FROM DOA_BLOG_COMMENTS WHERE PK_BLOG = '" . addslashes($pk_blog) . "' AND PARENT_COMMENT_ID = 0 AND STATUS = 1 AND ACTIVE = 1 ORDER BY CREATED_ON ASC");
if ($comment_stmt) {
  while (!$comment_stmt->EOF) {
    $cid = $comment_stmt->fields['PK_BLOG_COMMENT'];
    $comments[] = $comment_stmt->fields;
    $reply_stmt = $db->Execute("SELECT * FROM DOA_BLOG_COMMENTS WHERE PK_BLOG = '" . addslashes($pk_blog) . "' AND PARENT_COMMENT_ID = '" . addslashes($cid) . "' AND STATUS = 1 AND ACTIVE = 1 ORDER BY CREATED_ON ASC");
    if ($reply_stmt) {
      while (!$reply_stmt->EOF) {
        $comment_replies[$cid][] = $reply_stmt->fields;
        $reply_stmt->MoveNext();
      }
    }
    $comment_stmt->MoveNext();
  }
}

$page = 'blog';
$page_title = $post['title'] . ' | ' . SITE_NAME;
$tags = array_filter(array_map('trim', explode(',', $post['tags'] ?? '')));
include __DIR__ . '/v4/includes/header.php';
?>
<article class="pt-48 pb-20 px-4 sm:px-6 lg:px-8">
  <div class="max-w-3xl mx-auto">
    <a href="<?= $base ?>/blog.php" class="text-emerald-600 font-semibold text-sm">&larr; Back to the blog</a>
    <div class="flex items-center gap-2 text-sm text-emerald-600 font-semibold mt-6 mb-3">
      <span><?= e($post['category']) ?></span>
      <?php if (!empty($post['published_at'])): ?>
        <span class="text-gray-400">&middot; <?= e(date('M j, Y', strtotime($post['published_at']))) ?></span>
      <?php endif; ?>
      <span class="text-gray-400">&middot; <?= e($post['author']) ?></span>
    </div>
    <h1 class="text-premium-heading text-3xl md:text-4xl font-extrabold mb-6"><?= e($post['title']) ?></h1>
    <?php if (!empty($post['cover_image']) && file_exists($post['cover_image'])): ?>
      <div class="aspect-video rounded-2xl overflow-hidden bg-gray-100 mb-8 relative">
        <img src="<?= e($post['cover_image']) ?>" alt="<?= e($post['title']) ?>" class="absolute inset-0 w-full h-full object-cover">
      </div>
    <?php endif; ?>
    <div class="prose-doable"><?= $post['content'] ?></div>
    <?php if ($tags): ?>
      <div class="flex flex-wrap gap-2 mt-10 pt-6 border-t border-gray-100">
        <?php foreach ($tags as $t): ?>
          <span class="text-xs font-medium px-3 py-1 rounded-full bg-emerald-50 text-emerald-700">#<?= e($t) ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- COMMENTS -->
    <?php if (!empty($comments)): ?>
      <div id="commentsContainer" class="space-y-6 mt-12">
        <h2 class="text-2xl font-bold text-gray-900 mb-8">Comments</h2>
        <?php foreach ($comments as $comment): ?>
          <div class="comment-item bg-gray-50 rounded-xl p-6">
            <div class="flex items-start justify-between mb-2">
              <div>
                <span class="font-semibold text-gray-900"><?= e($comment['COMMENTER_NAME']) ?></span>
                <span class="text-sm text-gray-500 ml-3"><?= e(date('M j, Y g:i a', strtotime($comment['CREATED_ON']))) ?></span>
              </div>
              <button onclick="toggleReplyForm(this)" class="text-sm text-emerald-600 hover:text-emerald-800 font-medium">Reply</button>
            </div>
            <p class="text-gray-700"><?= e($comment['COMMENT']) ?></p>

            <div class="reply-form hidden mt-4 pl-6 border-l-2 border-emerald-200">
              <form class="replyForm" action="" method="POST">
                <input type="hidden" name="PARENT_COMMENT_ID" value="<?= e($comment['PK_BLOG_COMMENT']) ?>">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
                  <input type="text" placeholder="Your Name *" name="COMMENTER_NAME" required class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-sm">
                  <input type="email" placeholder="Your Email *" name="COMMENTER_EMAIL" required class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-sm">
                </div>
                <textarea rows="2" placeholder="Write a reply..." name="COMMENT" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-sm resize-y mb-2"></textarea>
                <button type="submit" class="bg-emerald-600 text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-emerald-700 transition">Post Reply</button>
                <button type="button" onclick="cancelReply(this)" class="text-gray-500 hover:text-gray-700 text-sm ml-2">Cancel</button>
              </form>
            </div>

            <?php if (!empty($comment_replies[$comment['PK_BLOG_COMMENT']])): ?>
              <div class="replies-container mt-4 pl-6 border-l-2 border-gray-200 space-y-4">
                <?php foreach ($comment_replies[$comment['PK_BLOG_COMMENT']] as $reply): ?>
                  <div class="reply-item bg-white rounded-lg p-4 shadow-sm">
                    <div>
                      <span class="font-semibold text-gray-900"><?= e($reply['COMMENTER_NAME']) ?></span>
                      <span class="text-sm text-gray-500 ml-3"><?= e(date('M j, Y g:i a', strtotime($reply['CREATED_ON']))) ?></span>
                    </div>
                    <p class="text-gray-700 mt-1"><?= e($reply['COMMENT']) ?></p>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- COMMENT FORM -->
    <div class="mt-16 border-t border-gray-200 pt-12">
      <h2 class="text-2xl font-bold text-gray-900 mb-8">Post a Comment</h2>
      <form action="" method="POST" class="mb-12">
        <input type="hidden" name="PARENT_COMMENT_ID" value="0">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
          <div>
            <label for="commentName" class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
            <input type="text" id="commentName" name="COMMENTER_NAME" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
          </div>
          <div>
            <label for="commentEmail" class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
            <input type="email" id="commentEmail" name="COMMENTER_EMAIL" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
          </div>
        </div>
        <div class="mb-4">
          <label for="commentContent" class="block text-sm font-medium text-gray-700 mb-1">Comment *</label>
          <textarea id="commentContent" name="COMMENT" rows="4" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition resize-y"></textarea>
        </div>
        <button type="submit" class="bg-emerald-600 text-white px-6 py-2 rounded-lg font-semibold hover:bg-emerald-700 transition duration-300">Post Comment</button>
      </form>
    </div>

    <div class="mt-12 card-premium p-8 text-center bg-gradient-to-br from-emerald-50 to-teal-50">
      <h3 class="text-xl font-bold text-gray-900 mb-2">Ready to run your business effortlessly?</h3>
      <p class="text-gray-600 mb-4">See DOable in a walkthrough.</p>
      <a href="https://calendly.com/robert-doable/30min" class="btn-premium">Schedule a Walkthrough</a>
    </div>
  </div>
</article>

<?php include __DIR__ . '/v4/includes/footer.php'; ?>

<script>
  function toggleReplyForm(button) {
    const commentItem = button.closest('.comment-item');
    const replyForm = commentItem.querySelector('.reply-form');
    document.querySelectorAll('.reply-form').forEach(form => {
      if (form !== replyForm) form.classList.add('hidden');
    });
    replyForm.classList.toggle('hidden');
  }

  function cancelReply(button) {
    const replyForm = button.closest('.reply-form');
    replyForm.classList.add('hidden');
    replyForm.querySelectorAll('input, textarea').forEach(input => {
      if (input.type !== 'hidden') input.value = '';
    });
  }
</script>