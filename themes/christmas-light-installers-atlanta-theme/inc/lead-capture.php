<?php
/** First-party estimate request, private Lead Inbox and one-use conversion receipt. */
if (!defined('ABSPATH')) exit;

function al_lead_field($name, $limit = 180, $multiline = false) {
    if (!isset($_POST[$name]) || !is_string($_POST[$name])) return '';
    $value = wp_unslash($_POST[$name]);
    $value = $multiline ? sanitize_textarea_field($value) : sanitize_text_field($value);
    return function_exists('mb_substr') ? mb_substr($value, 0, $limit) : substr($value, 0, $limit);
}

function al_register_inbox() {
    $caps = array();
    foreach (array('edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts') as $cap) {
        $caps[$cap] = 'manage_options'; // Restrict visitor PII to administrators.
    }
    register_post_type('al_inquiry', array(
        'labels' => array('name' => 'Atlanta Lead Inbox', 'singular_name' => 'Estimate Lead', 'menu_name' => 'Lead Inbox', 'all_items' => 'All Estimate Leads', 'edit_item' => 'Review Estimate Lead'),
        'public' => false, 'publicly_queryable' => false, 'exclude_from_search' => true,
        'show_ui' => true, 'show_in_menu' => true, 'show_in_rest' => false,
        'menu_icon' => 'dashicons-email-alt', 'supports' => array('title'),
        'capabilities' => $caps, 'map_meta_cap' => false,
    ));
}
add_action('init', 'al_register_inbox');

function al_lead_statuses() {
    return array('new' => 'New', 'qualified' => 'Qualified', 'estimate_scheduled' => 'Estimate scheduled', 'booked' => 'Booked job', 'unqualified' => 'Unqualified', 'closed' => 'Closed');
}

function al_lead_meta_box() {
    add_meta_box('al_inquiry_info', 'Inquiry details & disposition', 'al_lead_meta_box_html', 'al_inquiry', 'normal', 'high');
}
add_action('add_meta_boxes_al_inquiry', 'al_lead_meta_box');
function al_lead_meta_box_html($post) {
    wp_nonce_field('al_inquiry_status', 'al_inquiry_status_nonce');
    $status = get_post_meta($post->ID, '_al_status', true);
    echo '<p><label for="al_lead_status"><strong>Lead status: </strong></label><select name="al_lead_status" id="al_lead_status">';
    foreach (al_lead_statuses() as $value => $label) echo '<option value="' . esc_attr($value) . '" ' . selected($status, $value, false) . '>' . esc_html($label) . '</option>';
    echo '</select></p><table class="widefat striped"><tbody>';
    foreach (array('name'=>'Name','email'=>'Email','phone'=>'Phone','city'=>'Property city','zip'=>'ZIP','service'=>'Requested service','timing'=>'Preferred timing','message'=>'Project description','landing'=>'First landing page','referrer'=>'Referrer','utm_source'=>'UTM source','utm_medium'=>'UTM medium','utm_campaign'=>'UTM campaign','utm_term'=>'UTM term','utm_content'=>'UTM content','gclid'=>'GCLID','gbraid'=>'GBRAID','wbraid'=>'WBRAID','notification'=>'Email notification') as $key => $label) {
        $value = get_post_meta($post->ID, '_al_' . $key, true);
        echo '<tr><th style="width:190px">' . esc_html($label) . '</th><td style="overflow-wrap:anywhere">' . esc_html((string) $value) . '</td></tr>';
    }
    echo '</tbody></table><p>Only administrators can access this private inbox. Confirm each lead before marking it qualified or booked. Delete old personal data according to your approved retention policy.</p>';
}
function al_save_lead_status($post_id) {
    if (wp_is_post_revision($post_id) || !current_user_can('manage_options') || !isset($_POST['al_inquiry_status_nonce'])) return;
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['al_inquiry_status_nonce'])), 'al_inquiry_status')) return;
    $status = al_lead_field('al_lead_status', 30);
    if (isset(al_lead_statuses()[$status])) update_post_meta($post_id, '_al_status', $status);
}
add_action('save_post_al_inquiry', 'al_save_lead_status');
function al_inquiry_columns($columns) {
    return array('cb' => $columns['cb'], 'title'=>'Lead', 'al_city'=>'City', 'al_service'=>'Service', 'al_status'=>'Status', 'al_source'=>'Source', 'date'=>'Received');
}
add_filter('manage_al_inquiry_posts_columns','al_inquiry_columns');
function al_inquiry_column_value($column, $id) {
    if ($column === 'al_city') echo esc_html(get_post_meta($id,'_al_city',true));
    if ($column === 'al_service') echo esc_html(get_post_meta($id,'_al_service',true));
    if ($column === 'al_status') { $s = get_post_meta($id,'_al_status',true); $all = al_lead_statuses(); echo esc_html($all[$s] ?? 'New'); }
    if ($column === 'al_source') echo esc_html(get_post_meta($id,'_al_utm_source',true) ?: 'Direct / not attributed');
}
add_action('manage_al_inquiry_posts_custom_column','al_inquiry_column_value',10,2);

function al_redirect_lead($status, $token = '') {
    $args = array('estimate' => $status);
    if ($token) $args['lead_token'] = $token;
    wp_safe_redirect(add_query_arg($args, home_url('/contact/')), 303);
    exit;
}
function al_handle_lead() {
    $nonce = al_lead_field('al_nonce', 100);
    if (!$nonce || !wp_verify_nonce($nonce, 'al_lead')) al_redirect_lead('invalid');
    if (al_lead_field('website') !== '') al_redirect_lead('invalid');
    if (al_lead_field('consent', 3) !== '1') al_redirect_lead('invalid');
    $name = al_lead_field('name', 100); $email = sanitize_email(al_lead_field('email', 160));
    $phone = al_lead_field('phone', 40); $service = al_lead_field('service', 90);
    $city = al_lead_field('city', 90); $zip = al_lead_field('zip', 12);
    $timing = al_lead_field('timing', 80); $message = al_lead_field('message', 4000, true);
    $allowed_services = array('Residential holiday lighting','Commercial holiday lighting','Permanent outdoor lighting (availability to confirm)','Maintenance or removal (availability to confirm)','Other / not sure');
    if (!$name || !is_email($email) || !$message || !$city || !in_array($service, $allowed_services, true) || ($zip && !preg_match('/^\d{5}(?:-\d{4})?$/', $zip))) al_redirect_lead('invalid');
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $bucket = 'al_rate_' . substr(hash_hmac('sha256', $ip ?: 'unknown', wp_salt('auth')), 0, 32);
    $count = (int) get_transient($bucket);
    if ($count >= 6) al_redirect_lead('limited');
    set_transient($bucket, $count + 1, 10 * MINUTE_IN_SECONDS);
    $fingerprint = 'al_dup_' . substr(hash_hmac('sha256', strtolower($email).'|'.$message.'|'.$city, wp_salt('auth')), 0, 32);
    if (get_transient($fingerprint)) al_redirect_lead('duplicate');

    $fields = compact('name','email','phone','service','city','zip','timing','message');
    foreach (array('landing','referrer','utm_source','utm_medium','utm_campaign','utm_term','utm_content','gclid','gbraid','wbraid') as $key) $fields[$key] = al_lead_field($key, $key === 'landing' || $key === 'referrer' ? 400 : 180);
    // Lead records are admin-only, never public or exposed to REST.
    $id = wp_insert_post(array('post_type'=>'al_inquiry','post_status'=>'private','post_title'=>'Estimate: '.$name.' — '.$city,'post_content'=>'','post_author'=>0), true);
    if (is_wp_error($id) || !$id) al_redirect_lead('error');
    foreach ($fields as $key => $value) update_post_meta($id, '_al_' . $key, $value);
    update_post_meta($id, '_al_status', 'new');
    update_post_meta($id, '_al_notification', 'pending');
    set_transient($fingerprint, 1, 2 * MINUTE_IN_SECONDS);
    $to = al_opt('email', '');
    if (!is_email($to)) $to = get_option('admin_email');
    $body = "New Atlanta lighting estimate request (lead #" . $id . ")\n\n";
    foreach ($fields as $key => $value) $body .= ucwords(str_replace('_',' ',$key)) . ': ' . $value . "\n";
    $body .= "\nManage this lead in WordPress Dashboard > Lead Inbox.\n";
    $sent = is_email($to) ? wp_mail($to, 'Atlanta lighting estimate request #' . $id, $body, array('Reply-To: ' . $email)) : false;
    update_post_meta($id, '_al_notification', $sent ? 'WordPress mail accepted (delivery not verified)' : 'Mail failed; lead safely stored in Lead Inbox');
    $token = wp_generate_password(32, false, false);
    set_transient('al_lead_receipt_' . hash('sha256',$token), (int) $id, 20 * MINUTE_IN_SECONDS);
    al_redirect_lead('sent', $token);
}
add_action('admin_post_nopriv_al_lead','al_handle_lead');
add_action('admin_post_al_lead','al_handle_lead');

/** After redirect, atomically consume a random short-lived receipt for conversion counting. */
function al_claim_lead_receipt() {
    if (!isset($_POST['token']) || !is_string($_POST['token'])) wp_send_json_error(array('message'=>'Missing receipt'),400);
    $token = sanitize_text_field(wp_unslash($_POST['token']));
    if (!preg_match('/^[A-Za-z0-9]{32}$/', $token)) wp_send_json_error(array('message'=>'Invalid receipt'),400);
    $key = 'al_lead_receipt_' . hash('sha256',$token);
    $id = (int) get_transient($key);
    if (!$id || get_post_type($id) !== 'al_inquiry') wp_send_json_error(array('message'=>'Receipt expired or already used'),409);
    // WP transients are not atomic across parallel requests: persist a unique once-only claim in wp_options.
    if (!add_option('al_counted_' . hash('sha256',$token), (string) $id, '', false)) wp_send_json_error(array('message'=>'Already counted'),409);
    delete_transient($key);
    wp_schedule_single_event(time() + DAY_IN_SECONDS, 'al_purge_counted_receipt', array(hash('sha256',$token)));
    wp_send_json_success(array('event'=>'quote_request_submitted','lead_id'=>$id));
}
add_action('wp_ajax_nopriv_al_claim_lead_receipt','al_claim_lead_receipt');
add_action('wp_ajax_al_claim_lead_receipt','al_claim_lead_receipt');

function al_form() { ob_start(); ?>
<form class="estimate-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" id="al-estimate-form">
 <input type="hidden" name="action" value="al_lead"><?php wp_nonce_field('al_lead','al_nonce'); ?>
 <div class="hide-honey" aria-hidden="true"><label>Website <input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
 <?php foreach (array('landing','referrer','utm_source','utm_medium','utm_campaign','utm_term','utm_content','gclid','gbraid','wbraid') as $field): ?><input type="hidden" name="<?php echo esc_attr($field); ?>" data-attribution="<?php echo esc_attr($field); ?>" value=""><?php endforeach; ?>
 <div class="form-grid"><label>Full name <input name="name" required maxlength="100" autocomplete="name" placeholder="Your name"></label><label>Email address <input type="email" name="email" required maxlength="160" autocomplete="email" placeholder="contact@example.invalid"></label></div>
 <div class="form-grid"><label>Phone number <input type="tel" name="phone" maxlength="40" autocomplete="tel" placeholder="Your preferred contact number"></label><label>Property city <input name="city" required maxlength="90" autocomplete="address-level2" placeholder="e.g., Atlanta"></label></div>
 <div class="form-grid"><label>ZIP code (optional) <input name="zip" maxlength="10" inputmode="numeric" autocomplete="postal-code" placeholder="e.g., 30305"></label><label>Preferred installation timeframe <select name="timing"><option value="Not sure yet">Not sure yet</option><option>Within 2 weeks</option><option>Within 3–4 weeks</option><option>Later this holiday season</option><option>Planning ahead</option></select></label></div>
 <label>Service <select name="service"><option>Residential holiday lighting</option><option>Commercial holiday lighting</option><option>Permanent outdoor lighting (availability to confirm)</option><option>Maintenance or removal (availability to confirm)</option><option>Other / not sure</option></select></label>
 <label>Tell us about your project <textarea name="message" required maxlength="4000" rows="5" placeholder="Property type, roofline or trees, design ideas, access details, and ideal dates"></textarea></label>
 <label class="consent-row"><input type="checkbox" name="consent" value="1" required><span>I agree to be contacted about this estimate request<?php $privacy = get_page_by_path('privacy-policy'); if ($privacy): ?> and have reviewed the <a href="<?php echo esc_url(get_permalink($privacy)); ?>">Privacy Policy</a><?php endif; ?>.</span></label>
 <button class="btn btn-primary" type="submit">Request My Free Estimate <span aria-hidden="true">↗</span></button>
 <p class="form-note">No payment is required to send a request. Availability, services, timelines and pricing are confirmed in your individual estimate. Submissions are stored privately in the WordPress Lead Inbox.</p>
</form><?php return ob_get_clean(); }
add_shortcode('atlanta_estimate_form','al_form');

function al_purge_counted_receipt($hash) { if (is_string($hash) && preg_match('/^[a-f0-9]{64}$/', $hash)) delete_option('al_counted_'.$hash); }
add_action('al_purge_counted_receipt', 'al_purge_counted_receipt');

/** Integrate private estimate records with WordPress Tools > Export/Erase Personal Data. */
function al_leads_privacy_exporters($exporters) {
    $exporters['atlanta-estimate-leads'] = array('exporter_friendly_name'=>'Atlanta Estimate Leads','callback'=>'al_leads_privacy_export');
    return $exporters;
}
add_filter('wp_privacy_personal_data_exporters','al_leads_privacy_exporters');
function al_leads_privacy_erasers($erasers) {
    $erasers['atlanta-estimate-leads'] = array('eraser_friendly_name'=>'Atlanta Estimate Leads','callback'=>'al_leads_privacy_erase');
    return $erasers;
}
add_filter('wp_privacy_personal_data_erasers','al_leads_privacy_erasers');
function al_leads_privacy_ids($email, $page) {
    if (!is_email($email)) return array();
    return get_posts(array('post_type'=>'al_inquiry','post_status'=>'private','fields'=>'ids',
      'posts_per_page'=>20,'paged'=>max(1,(int)$page), 'orderby'=>'ID','order'=>'ASC',
      'meta_query'=>array(array('key'=>'_al_email','value'=>sanitize_email($email),'compare'=>'=')),
      'suppress_filters'=>true));
}
function al_leads_privacy_export($email, $page=1) {
    $ids = al_leads_privacy_ids($email,$page); $data=array();
    foreach ($ids as $id) {
        $items=array();
        foreach (array('name','email','phone','service','city','zip','timing','message','landing','referrer','utm_source','utm_medium','utm_campaign','utm_term','utm_content','gclid','gbraid','wbraid','status') as $field) {
            $value=get_post_meta($id,'_al_'.$field,true);
            if ($value !== '') $items[]=array('name'=>ucwords(str_replace('_',' ',$field)),'value'=>(string)$value);
        }
        $data[]=array('group_id'=>'atlanta-estimate-leads','group_label'=>'Atlanta Estimate Leads','item_id'=>'lead-'.$id,'data'=>$items);
    }
    return array('data'=>$data,'done'=>count($ids)<20);
}
function al_leads_privacy_erase($email, $page=1) {
    // Always operate on the first remaining page because successful deletes shift results.
    $ids=al_leads_privacy_ids($email,1); $removed=false; $retained=false;
    foreach ($ids as $id) {
        // Directly delete the private lead and all associated personal metadata.
        if (wp_delete_post($id,true)) $removed=true;
        else $retained=true;
    }
    // Deleting shifts pagination, so continue from page 1 while matches remain.
    $more = count(al_leads_privacy_ids($email,1)) > 0;
    return array('items_removed'=>$removed,'items_retained'=>$retained,'messages'=>$retained ? array('At least one lead could not be erased automatically; review in Lead Inbox.') : array(), 'done'=>!$more || $retained);
}
