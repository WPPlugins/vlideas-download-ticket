<?php
/**
 * Plugin Name: VLideas Download Ticket
 * Description: Local read-only order download permission triage for WooCommerce.
 * Requires Plugins: woocommerce
 * Version: 0.1.0
 * Author: VLideas
 * License: GPL-2.0-or-later
 * Text Domain: vlideas-download-ticket
 */
if (!defined('ABSPATH')) { exit; }
add_action('before_woocommerce_init', function () {
    if (class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});
add_action('admin_menu',function(){add_management_page('Download Ticket','Download Ticket','manage_woocommerce','vlideas-download-ticket','vlideas_download_ticket_page');});
/** Pure comparison: does not read file paths, URLs, or customer identity. */
function vlideas_download_ticket_facts($permissions, $product_files, $now) {
    $facts=[];
    foreach ($permissions as $row) {
        $pid=(int)$row['product_id'];$file=(string)$row['download_id'];
        $facts[]=[
            'product_id'=>$pid,
            'association'=>!isset($product_files[$pid])?'product_missing':(in_array($file,$product_files[$pid],true)?'present':'file_missing'),
            'remaining'=>$row['remaining']===''?'unlimited':max(0,(int)$row['remaining']),
            'expired'=>!empty($row['expires']) && (int)$row['expires']<$now,
        ];
    }
    return $facts;
}
function vlideas_download_ticket_page() {
    if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('Access denied.','vlideas-download-ticket')); }
    echo '<div class="wrap"><h1>Download Ticket</h1><p>Check one order’s download permissions without changing anything. See outdated file associations and the next checks to make.</p><p>Local and read-only: no network requests, customer identity, file paths or signed links in this report.</p>';
    echo '<details><summary>Optional feedback and future features</summary><p>This plugin is free. Would batch checks and history be useful at a possible future price of €9/month per site? No paid product or subscription is available. <a href="mailto:vlab.incubator@gmail.com?subject=Download%20Ticket%20feedback">Send voluntary feedback by email</a>. Your email app opens only when you click. Do not include customer data or signed links. No telemetry or mailing-list enrollment.</p></details>';
    if (!function_exists('wc_get_order')) {echo '<p>WooCommerce must be active.</p></div>';return;}
    echo '<form method="post">';wp_nonce_field('vlideas_download_ticket','vlideas_ticket_nonce');
    echo '<label>Order ID <input type="number" name="order_id" min="1" required></label>';submit_button('Inspect order');echo '</form>';
    if (!isset($_POST['vlideas_ticket_nonce'])) {echo '</div>';return;}
    check_admin_referer('vlideas_download_ticket','vlideas_ticket_nonce');
    $id=isset($_POST['order_id'])?absint(wp_unslash($_POST['order_id'])):0;
    if (!$id) {echo '<p>Enter a valid order ID.</p></div>';return;}
    $order=wc_get_order($id);
    if (!$order || $order->get_type()!=='shop_order') {echo '<p>Order not found.</p></div>';return;}
    $downloads=WC_Data_Store::load('customer-download')->get_downloads(['order_id'=>$id,'limit'=>101]);
    $rows=[];$files=[];
    foreach (array_slice($downloads,0,100) as $download) {
        $pid=$download->get_product_id();$product=wc_get_product($pid);
        if ($product) {$files[$pid]=array_keys($product->get_downloads());}
        $expires=$download->get_access_expires();
        $rows[]=['product_id'=>$pid,'download_id'=>$download->get_download_id(),'remaining'=>$download->get_downloads_remaining(),'expires'=>$expires?$expires->getTimestamp():0];
    }
    $report=['order_status'=>$order->get_status(),'download_access_allowed'=>(bool)$order->is_download_permitted(),'permission_rows'=>vlideas_download_ticket_facts($rows,$files,time()),'truncated'=>count($downloads)>100,'not_tested'=>['File content/existence','Authenticated customer link','Browser/hosting transport']];
    echo '<h2>Download check results — Order #'.esc_html((string)$id).'</h2><p><strong>Order status:</strong> '.esc_html(wc_get_order_status_name($report['order_status'])).'</p>';
    echo '<p><strong>Order access:</strong> '.($report['download_access_allowed']?'<span>Allowed by WooCommerce</span>':'<span>Not currently allowed by WooCommerce</span>').'</p>';
    if (!$report['permission_rows']) { echo '<h3>No download permissions found</h3><p>Conclusion: WooCommerce returned no download-access rows for this order. This does not explain why. Next: confirm the order contains a downloadable product and check its order status before changing anything.</p>'; }
    foreach ($report['permission_rows'] as $row) {
        echo '<section style="background:#fff;border:1px solid #c3c4c7;padding:12px;margin:12px 0"><h3>Product #'.esc_html((string)$row['product_id']).'</h3>';
        if ($row['association']==='present') { echo '<p><strong>File association:</strong> Present — the permission points to a file currently listed on this product.</p><p><strong>Conclusion:</strong> The saved association looks consistent. <strong>Next:</strong> ask the affected customer to retry their own download in a private browser window (signing in if required); this report cannot test the customer link or hosting.</p>'; }
        elseif ($row['association']==='file_missing') { echo '<p><strong>File association:</strong> Not found — the permission refers to a file no longer listed on this product.</p><p><strong>Conclusion:</strong> The product file may have been replaced or removed. <strong>Next:</strong> compare the product download settings with the order history; do not regenerate access until you understand the effect.</p>'; }
        else { echo '<p><strong>File association:</strong> Product unavailable — current product files could not be checked.</p><p><strong>Conclusion:</strong> The product may have been deleted or unavailable. <strong>Next:</strong> check the product in WooCommerce and its catalog/trash.</p>'; }
        echo '<p><strong>Downloads remaining:</strong> '.($row['remaining']==='unlimited'?'Unlimited':esc_html((string)$row['remaining'])).' · <strong>Expiry:</strong> '.($row['expired']?'<strong>Expired</strong>':'Not reported as expired').'</p>';
        if ($row['remaining'] === 0) echo '<p><strong>Limit reached:</strong> no downloads remain on this permission. Review the configured limit and order history; this tool does not reset it.</p>';
        if ($row['expired']) echo '<p><strong>Next:</strong> review the product’s download expiry policy and order details; this tool does not extend access.</p>';
        echo '</section>';
    }
    if ($report['truncated']) echo '<p>Only the first 100 permission rows are shown.</p>';
    echo '<details><summary>Technical details (for support)</summary><pre style="white-space:pre-wrap">'.esc_html(wp_json_encode($report,JSON_PRETTY_PRINT)).'</pre></details>';
    echo '<p><strong>Important:</strong> this report does not test file contents, the customer’s authenticated link, browser or hosting transport. Share only these redacted findings and the browser error with your host — never a signed link.</p></div>';
}
