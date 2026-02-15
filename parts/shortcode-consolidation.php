<?php
/**
 * ショートコード統一管理画面
 */
if (!defined('ABSPATH')) {
    exit;
}

$duplicate_products = $this->get_duplicate_products();
$all_products = $this->get_all_products();
$unused_products = $this->get_unused_products_list();

$active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'duplicates';
?>

<div class="wrap yyi-rinker-consolidation">
    <h1>ショートコード統一</h1>

    <nav class="nav-tab-wrapper">
        <a href="?post_type=yyi_rinker&page=yyi-rinker-consolidation&tab=duplicates"
            class="nav-tab <?php echo $active_tab === 'duplicates' ? 'nav-tab-active' : ''; ?>">
            重複商品 (
            <?php echo count($duplicate_products); ?>)
        </a>
        <a href="?post_type=yyi_rinker&page=yyi-rinker-consolidation&tab=manual"
            class="nav-tab <?php echo $active_tab === 'manual' ? 'nav-tab-active' : ''; ?>">
            手動選択
        </a>
        <a href="?post_type=yyi_rinker&page=yyi-rinker-consolidation&tab=unused"
            class="nav-tab <?php echo $active_tab === 'unused' ? 'nav-tab-active' : ''; ?>">
            未使用商品 (
            <?php echo count($unused_products); ?>)
        </a>
    </nav>

    <div class="tab-content" style="margin-top: 20px;">
        <?php if ($active_tab === 'duplicates'): ?>
            <!-- 重複商品タブ -->
            <div id="duplicates-tab">
                <?php if (empty($duplicate_products)): ?>
                    <p>同じタイトルを持つ重複商品はありません。</p>
                <?php else: ?>
                    <p>同じタイトルを持つ商品が
                        <?php echo count($duplicate_products); ?>グループ見つかりました。統一先を選択して「ショートコードを統一」ボタンをクリックしてください。
                    </p>

                    <!-- 一括統一ボタン -->
                    <div class="bulk-consolidate-box"
                        style="background: #f0f6fc; border: 1px solid #c3d1e0; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
                        <p style="margin: 0 0 10px 0;"><strong>一括統一</strong>: すべてのグループで最も古い商品（最初に登録された商品）に統一します。</p>
                        <button type="button" id="bulk-consolidate-btn" class="button button-primary button-hero">
                            すべての重複商品を一括統一（<?php echo count($duplicate_products); ?>グループ）
                        </button>
                        <span class="spinner" id="bulk-spinner" style="float: none; margin-top: 0;"></span>
                        <div id="bulk-progress" style="display: none; margin-top: 15px;">
                            <div class="progress-bar"
                                style="background: #e0e0e0; height: 20px; border-radius: 10px; overflow: hidden;">
                                <div class="progress-fill"
                                    style="background: #0073aa; height: 100%; width: 0%; transition: width 0.3s;"></div>
                            </div>
                            <p class="progress-text" style="margin: 5px 0 0 0;">処理中: <span class="current">0</span> / <span
                                    class="total"><?php echo count($duplicate_products); ?></span> グループ</p>
                        </div>
                        <span id="bulk-result-message" class="result-message" style="display: block; margin-top: 10px;"></span>
                    </div>

                    <?php
                    // 一括統一用のデータを準備
                    $bulk_data = [];
                    foreach ($duplicate_products as $title => $products) {
                        // 最初の商品（最も古い）をターゲットに
                        $target_id = $products[0]['id'];
                        $source_ids = [];
                        for ($i = 1; $i < count($products); $i++) {
                            $source_ids[] = $products[$i]['id'];
                        }
                        if (!empty($source_ids)) {
                            $bulk_data[] = [
                                'title' => $title,
                                'target_id' => $target_id,
                                'source_ids' => $source_ids,
                            ];
                        }
                    }
                    ?>
                    <?php foreach ($duplicate_products as $title => $products): ?>
                        <div class="duplicate-group"
                            style="background: #fff; border: 1px solid #ccd0d4; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
                            <h3 style="margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                <?php echo esc_html($title); ?>
                                <span style="font-size: 12px; color: #666; font-weight: normal;">(
                                    <?php echo count($products); ?>件)
                                </span>
                            </h3>

                            <form class="consolidate-form" data-group="<?php echo esc_attr(sanitize_title($title)); ?>">
                                <table class="widefat striped" style="margin-bottom: 15px;">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">統一先</th>
                                            <th>商品ID</th>
                                            <th>ショートコード</th>
                                            <th>登録日</th>
                                            <th>使用記事</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($products as $index => $product): ?>
                                            <tr>
                                                <td>
                                                    <input type="radio" name="target_id" value="<?php echo esc_attr($product['id']); ?>"
                                                        <?php echo $index === 0 ? 'checked' : ''; ?>>
                                                </td>
                                                <td>
                                                    <?php echo esc_html($product['id']); ?>
                                                </td>
                                                <td>
                                                    <code>[itemlink post_id="<?php echo esc_html($product['id']); ?>"]</code>
                                                </td>
                                                <td>
                                                    <?php echo esc_html(date('Y/m/d H:i', strtotime($product['date']))); ?>
                                                </td>
                                                <td>
                                                    <?php if (empty($product['used_posts'])): ?>
                                                        <span style="color: #999;">未使用</span>
                                                    <?php else: ?>
                                                        <?php foreach ($product['used_posts'] as $used_post): ?>
                                                            <a href="<?php echo admin_url('post.php?post=' . $used_post->ID . '&action=edit'); ?>"
                                                                target="_blank">
                                                                [
                                                                <?php echo esc_html($used_post->ID); ?>]
                                                            </a>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                                <input type="hidden" name="all_ids"
                                    value="<?php echo esc_attr(implode(',', array_column($products, 'id'))); ?>">
                                <button type="submit" class="button button-primary consolidate-btn">
                                    ショートコードを統一
                                </button>
                                <span class="spinner" style="float: none; margin-top: 0;"></span>
                                <span class="result-message" style="margin-left: 10px;"></span>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        <?php elseif ($active_tab === 'manual'): ?>
            <!-- 手動選択タブ -->
            <div id="manual-tab">
                <p>任意の2つの商品を選んでショートコードを統一できます。「統一元」の商品のショートコードが「統一先」に置き換わります。</p>

                <form id="manual-consolidate-form"
                    style="background: #fff; border: 1px solid #ccd0d4; padding: 20px; border-radius: 4px;">
                    <table class="form-table">
                        <tr>
                            <th><label for="target-product">統一先（残す商品）</label></th>
                            <td>
                                <select id="target-product" name="target_id" style="min-width: 400px;">
                                    <option value="">-- 選択してください --</option>
                                    <?php foreach ($all_products as $product): ?>
                                        <option value="<?php echo esc_attr($product['id']); ?>">
                                            [
                                            <?php echo esc_html($product['id']); ?>]
                                            <?php echo esc_html($product['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="source-product">統一元（置き換える商品）</label></th>
                            <td>
                                <select id="source-product" name="source_id" style="min-width: 400px;">
                                    <option value="">-- 選択してください --</option>
                                    <?php foreach ($all_products as $product): ?>
                                        <option value="<?php echo esc_attr($product['id']); ?>">
                                            [
                                            <?php echo esc_html($product['id']); ?>]
                                            <?php echo esc_html($product['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    </table>

                    <p class="description" style="margin-bottom: 15px;">
                        ※ 統一を実行すると、記事内の <code>[itemlink post_id="統一元ID"]</code> が <code>[itemlink post_id="統一先ID"]</code>
                        に置き換わります。
                    </p>

                    <button type="submit" class="button button-primary">ショートコードを統一</button>
                    <span class="spinner" style="float: none; margin-top: 0;"></span>
                    <span class="result-message" style="margin-left: 10px;"></span>
                </form>
            </div>

        <?php elseif ($active_tab === 'unused'): ?>
            <!-- 未使用商品タブ -->
            <div id="unused-tab">
                <?php if (empty($unused_products)): ?>
                    <p>未使用の商品はありません。</p>
                <?php else: ?>
                    <p>以下の商品は記事で使用されていません。選択して削除できます。</p>

                    <form id="delete-unused-form"
                        style="background: #fff; border: 1px solid #ccd0d4; padding: 20px; border-radius: 4px;">
                        <p>
                            <label>
                                <input type="checkbox" id="select-all-unused"> すべて選択
                            </label>
                        </p>

                        <table class="widefat striped" style="margin-bottom: 15px;">
                            <thead>
                                <tr>
                                    <th style="width: 30px;"><input type="checkbox" id="select-all-rows"></th>
                                    <th>商品ID</th>
                                    <th>商品名</th>
                                    <th>ショートコード</th>
                                    <th>登録日</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($unused_products as $product): ?>
                                    <tr data-id="<?php echo esc_attr($product['id']); ?>">
                                        <td>
                                            <input type="checkbox" name="product_ids[]"
                                                value="<?php echo esc_attr($product['id']); ?>" class="unused-checkbox">
                                        </td>
                                        <td>
                                            <?php echo esc_html($product['id']); ?>
                                        </td>
                                        <td>
                                            <?php echo esc_html($product['title']); ?>
                                        </td>
                                        <td>
                                            <code>[itemlink post_id="<?php echo esc_html($product['id']); ?>"]</code>
                                        </td>
                                        <td>
                                            <?php echo esc_html(date('Y/m/d H:i', strtotime($product['date']))); ?>
                                        </td>
                                        <td>
                                            <a href="<?php echo admin_url('post.php?post=' . $product['id'] . '&action=edit'); ?>"
                                                target="_blank">編集</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <button type="submit" class="button button-primary" style="background: #dc3545; border-color: #dc3545;">
                            選択した商品を削除
                        </button>
                        <span class="spinner" style="float: none; margin-top: 0;"></span>
                        <span class="result-message" style="margin-left: 10px;"></span>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .yyi-rinker-consolidation .duplicate-group {
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .yyi-rinker-consolidation .result-message {
        display: inline-block;
    }

    .yyi-rinker-consolidation .result-message.success {
        color: #46b450;
    }

    .yyi-rinker-consolidation .result-message.error {
        color: #dc3545;
    }

    .yyi-rinker-consolidation code {
        background: #f1f1f1;
        padding: 2px 6px;
        border-radius: 3px;
    }
</style>

<script type="text/javascript">
    (function ($) {
        // 一括統一用データ
        var bulkData = <?php echo json_encode($bulk_data ?? []); ?>;
        var consolidateNonce = '<?php echo wp_create_nonce($this->add_prefix('consolidate_shortcode')); ?>';

        // 一括統一ボタン
        $('#bulk-consolidate-btn').on('click', function() {
            if (bulkData.length === 0) {
                alert('統一する重複商品がありません');
                return;
            }

            if (!confirm('すべての重複商品（' + bulkData.length + 'グループ）を一括統一しますか？\n\n各グループで最も古い商品（最初に登録された商品）に統一されます。\nこの操作は取り消せません。')) {
                return;
            }

            var $btn = $(this);
            var $spinner = $('#bulk-spinner');
            var $progress = $('#bulk-progress');
            var $progressFill = $progress.find('.progress-fill');
            var $currentText = $progress.find('.current');
            var $message = $('#bulk-result-message');

            $btn.prop('disabled', true);
            $spinner.addClass('is-active');
            $progress.show();
            $message.text('').removeClass('success error');

            var totalGroups = bulkData.length;
            var completedGroups = 0;
            var totalReplacedPosts = 0;
            var errors = [];

            // 順次処理
            function processNext(index) {
                if (index >= bulkData.length) {
                    // 完了
                    $spinner.removeClass('is-active');
                    if (errors.length > 0) {
                        $message.text('完了（' + totalReplacedPosts + '件の記事を更新、' + errors.length + '件のエラー）').addClass('error');
                    } else {
                        $message.text('すべての重複商品を統一しました（' + totalReplacedPosts + '件の記事を更新）').addClass('success');
                    }
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                    return;
                }

                var group = bulkData[index];
                
                $.ajax({
                    url: ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'yyi_rinker_consolidate_shortcode',
                        _wpnonce: consolidateNonce,
                        target_id: group.target_id,
                        source_ids: group.source_ids
                    }
                }).done(function(response) {
                    if (response.success) {
                        totalReplacedPosts += response.data.replaced_posts.length;
                    } else {
                        errors.push(group.title + ': ' + response.data.message);
                    }
                }).fail(function() {
                    errors.push(group.title + ': 通信エラー');
                }).always(function() {
                    completedGroups++;
                    var percent = Math.round((completedGroups / totalGroups) * 100);
                    $progressFill.css('width', percent + '%');
                    $currentText.text(completedGroups);
                    
                    // 次のグループを処理
                    processNext(index + 1);
                });
            }

            // 処理開始
            processNext(0);
        });

        // 重複商品のショートコード統一
                  $('.consolidate-form').on('submit', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $form.find('.consolidate-btn');
            var $spinner = $form.find('.spinner');
            var $message = $form.find('.result-message');

            var targetId = $form.find('input[name="target_id"]:checked').val();
            var allIds = $form.find('input[name="all_ids"]').val().split(',');
            var sourceIds = allIds.filter(function (id) { return id != targetId; });

            if (!targetId) {
                alert('統一先を選択してください');
                return;
            }

            if (!confirm('ショートコードを統一しますか？この操作は取り消せません。')) {
                return;
            }

            $btn.prop('disabled', true);
            $spinner.addClass('is-active');
            $message.text('').removeClass('success error');

            $.ajax({
                url: ajaxurl,
                method: 'POST',
                data: {
                    action: 'yyi_rinker_consolidate_shortcode',
                    _wpnonce: '<?php echo wp_create_nonce($this->add_prefix('consolidate_shortcode')); ?>',
                    target_id: targetId,
                    source_ids: sourceIds
                }
            }).done(function (response) {
                if (response.success) {
                    $message.text(response.data.message + ' (' + response.data.replaced_posts.length + '件の記事を更新)').addClass('success');
                    setTimeout(function () {
                        location.reload();
                    }, 2000);
                } else {
                    $message.text(response.data.message).addClass('error');
                }
            }).fail(function () {
                $message.text('通信エラーが発生しました').addClass('error');
            }).always(function () {
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
            });
        });

        // 手動選択のショートコード統一
        $('#manual-consolidate-form').on('submit', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            var $spinner = $form.find('.spinner');
            var $message = $form.find('.result-message');

            var targetId = $('#target-product').val();
            var sourceId = $('#source-product').val();

            if (!targetId || !sourceId) {
                alert('統一先と統一元を選択してください');
                return;
            }

            if (targetId === sourceId) {
                alert('統一先と統一元が同じです');
                return;
            }

            if (!confirm('ショートコードを統一しますか？この操作は取り消せません。')) {
                return;
            }

            $btn.prop('disabled', true);
            $spinner.addClass('is-active');
            $message.text('').removeClass('success error');

            $.ajax({
                url: ajaxurl,
                method: 'POST',
                data: {
                    action: 'yyi_rinker_consolidate_shortcode',
                    _wpnonce: '<?php echo wp_create_nonce($this->add_prefix('consolidate_shortcode')); ?>',
                    target_id: targetId,
                    source_ids: [sourceId]
                }
            }).done(function (response) {
                if (response.success) {
                    $message.text(response.data.message + ' (' + response.data.replaced_posts.length + '件の記事を更新)').addClass('success');
                } else {
                    $message.text(response.data.message).addClass('error');
                }
            }).fail(function () {
                $message.text('通信エラーが発生しました').addClass('error');
            }).always(function () {
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
            });
        });

        // 未使用商品の全選択
        $('#select-all-unused, #select-all-rows').on('change', function () {
            $('.unused-checkbox').prop('checked', $(this).prop('checked'));
        });

        // 未使用商品の削除
        $('#delete-unused-form').on('submit', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            var $spinner = $form.find('.spinner');
            var $message = $form.find('.result-message');

            var productIds = [];
            $('.unused-checkbox:checked').each(function () {
                productIds.push($(this).val());
            });

            if (productIds.length === 0) {
                alert('削除する商品を選択してください');
                return;
            }

            if (!confirm(productIds.length + '件の商品を削除しますか？この操作は取り消せません。')) {
                return;
            }

            $btn.prop('disabled', true);
            $spinner.addClass('is-active');
            $message.text('').removeClass('success error');

            $.ajax({
                url: ajaxurl,
                method: 'POST',
                data: {
                    action: 'yyi_rinker_delete_unused_products',
                    _wpnonce: '<?php echo wp_create_nonce($this->add_prefix('delete_unused_products')); ?>',
                    product_ids: productIds
                }
            }).done(function (response) {
                if (response.success) {
                    $message.text(response.data.message).addClass('success');
                    // 削除された行を非表示
                    response.data.deleted_ids.forEach(function (id) {
                        $('tr[data-id="' + id + '"]').fadeOut();
                    });
                    setTimeout(function () {
                        location.reload();
                    }, 2000);
                } else {
                    $message.text(response.data.message).addClass('error');
                }
            }).fail(function () {
                $message.text('通信エラーが発生しました').addClass('error');
            }).always(function () {
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
            });
        });
    })(jQuery);
</script>