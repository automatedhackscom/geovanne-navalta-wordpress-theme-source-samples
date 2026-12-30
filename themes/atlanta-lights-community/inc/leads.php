<?php
if (!defined('ABSPATH')) exit;
add_action('init',function () {
 register_post_type('cla_lead',[
  'labels'=>['name'=>'Estimate Requests','singular_name'=>'Estimate Request','menu_name'=>'Estimate Requests','edit_item'=>'Review Estimate Request','all_items'=>'All Estimate Requests'],
  'public'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'show_ui'=>true,'show_in_menu'=>'cla-settings',
  'show_in_rest'=>false,'supports'=>['title'],'capability_type'=>'post', 'capabilities'=>['create_posts'=>'do_not_allow'], 'map_meta_cap'=>true,
 ]);
});
add_action('wp_ajax_cla_send_estimate','cla_submit_estimate');
add_action('wp_ajax_nopriv_cla_send_estimate','cla_submit_estimate');
add_action('admin_post_cla_send_estimate','cla_submit_estimate');
add_action('admin_post_nopriv_cla_send_estimate','cla_submit_estimate');
function cla_submit_estimate() {
 $is_ajax=wp_doing_ajax();
 $fail=function($message,$code=400) use($is_ajax) {
   if($is_ajax)wp_send_json_error(['message'=>$message],$code);
   wp_safe_redirect(add_query_arg('estimate','error',wp_get_referer()?:home_url('/')));exit;
 };
 if(strtoupper($_SERVER['REQUEST_METHOD']??'')!=='POST')$fail('Invalid request.',405);
 if(!isset($_POST['cla_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['cla_nonce'])),'cla_send_estimate'))$fail('Your session expired. Please refresh and retry.',403);
 if(!empty($_POST['website']))$fail('Request rejected.');
 $data=[];foreach(['lead_name','lead_email','lead_phone','lead_address','lead_service','lead_message','source_url'] as $field) {
   $v=isset($_POST[$field]) && is_scalar($_POST[$field]) ? wp_unslash($_POST[$field]) : '';
   $data[$field]=($field==='lead_message')?sanitize_textarea_field($v):sanitize_text_field($v);
 }
 $data['lead_email']=sanitize_email($data['lead_email']);
 if(!isset($_POST['lead_consent']) || $_POST['lead_consent']!=='1')$fail('Please agree to be contacted.');
 if(strlen($data['lead_name'])>240 || strlen($data['lead_email'])>254 || strlen($data['lead_phone'])>60 || strlen($data['lead_message'])>4000)$fail('Field too long.');
 if(strlen($data['lead_name'])<2 || !is_email($data['lead_email']) || strlen($data['lead_phone'])<7)$fail('Enter your name, a valid email, and phone number.');
 $service_allowed=array_column(cla_services(),'title');
 if($data['lead_service'] && !in_array($data['lead_service'],$service_allowed,true))$fail('Invalid service choice.');
 $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'';
 $key='cla_limit_'.md5($ip.'|'.strtolower($data['lead_email']));
 if(get_transient($key))$fail('Please allow a few minutes before sending another request.',429);
 $id=wp_insert_post(['post_type'=>'cla_lead','post_status'=>'private','post_title'=>wp_strip_all_tags($data['lead_name'].' — '.gmdate('Y-m-d H:i'))],true);
 if(is_wp_error($id))$fail('Unable to save request.',500);
 foreach($data as $field=>$value) update_post_meta($id,'_cla_'.$field,$value);
 update_post_meta($id,'_cla_received_at',current_time('mysql'));
 set_transient($key,1,180);
 $notify=cla_opt('notification_email',get_option('admin_email'));
 if(is_email($notify)) {
  $subject='New Christmas Lighting Estimate #'.$id;
  $message="New estimate request\n\nName: {$data['lead_name']}\nEmail: {$data['lead_email']}\nPhone: {$data['lead_phone']}\nAddress: {$data['lead_address']}\nService: {$data['lead_service']}\nMessage: {$data['lead_message']}\nSource: {$data['source_url']}\n\nReview in WordPress: ".admin_url('post.php?post='.$id.'&action=edit');
  wp_mail($notify,$subject,$message,['Reply-To: '.$data['lead_email']]);
 }
 if($is_ajax)wp_send_json_success(['message'=>'Your estimate request has been received.'],200);
 wp_safe_redirect(add_query_arg('estimate','success',wp_get_referer()?:home_url('/')));exit;
}
add_action('add_meta_boxes_cla_lead', function() {
 add_meta_box('cla_lead_data','Request Details',function($post) {
  $fields=['lead_name'=>'Name','lead_email'=>'Email','lead_phone'=>'Phone','lead_address'=>'Property Address','lead_service'=>'Service','lead_message'=>'Project Details','source_url'=>'Source','received_at'=>'Received'];
  echo '<table class="widefat striped"><tbody>';
  foreach($fields as $key=>$label)echo '<tr><th style="width:160px">'.esc_html($label).'</th><td>'.nl2br(esc_html(get_post_meta($post->ID,'_cla_'.$key,true))).'</td></tr>';
  echo '</tbody></table>';
 },'cla_lead','normal','high');
});
add_filter('manage_cla_lead_posts_columns', function($columns) {
 return ['cb'=>'<input type="checkbox">','title'=>'Contact Name','cla_email'=>'Email','cla_phone'=>'Phone','cla_service'=>'Requested Service','date'=>'Received'];
});
add_action('manage_cla_lead_posts_custom_column',function($column,$id){
 $meta=['cla_email'=>'lead_email','cla_phone'=>'lead_phone','cla_service'=>'lead_service'];
 if(isset($meta[$column]))echo esc_html(get_post_meta($id,'_cla_'.$meta[$column],true));
},10,2);
add_filter('post_row_actions',function($actions,$post) {if($post->post_type==='cla_lead')unset($actions['view'],$actions['inline hide-if-no-js']);return $actions;},10,2);
add_action('admin_notices',function() {
 if(!current_user_can('edit_posts') || !isset($_GET['post_type']) || $_GET['post_type']!=='cla_lead')return;
 echo '<div class="notice notice-info"><p>Estimate leads are private WordPress records. Configure notification email in Atlanta Lights → Theme Settings. <a href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=cla_export_leads'),'cla_export_leads')).'">Export leads as CSV</a> (administrators only).</p></div>';
});

add_action('admin_post_cla_export_leads',function() {
 if(!current_user_can('manage_options'))wp_die('Insufficient permissions.',403);
 check_admin_referer('cla_export_leads');
 if(headers_sent())wp_die('Cannot start CSV download: headers already sent.');
 nocache_headers();
 header('Content-Type: text/csv; charset=utf-8');
 header('Content-Disposition: attachment; filename="atlanta-lights-leads-'.gmdate('Y-m-d').'.csv"');
 $stream=fopen('php://output','w');
 if(!$stream)exit;
 fputcsv($stream,['ID','Received','Name','Email','Phone','Address','Service','Message','Source']);
 $page=1;
 do {
  $posts=get_posts(['post_type'=>'cla_lead','post_status'=>'private','numberposts'=>200,'paged'=>$page,'orderby'=>'date','order'=>'DESC','suppress_filters'=>true]);
  foreach($posts as $post){
   $row=[$post->ID,get_post_meta($post->ID,'_cla_received_at',true)];
   foreach(['lead_name','lead_email','lead_phone','lead_address','lead_service','lead_message','source_url'] as $k){
    $v=(string)get_post_meta($post->ID,'_cla_'.$k,true);
    // Protect spreadsheet consumers from formula injection in untrusted lead fields.
    if(preg_match('/^[\s]*[=+@\-]/u',$v))$v="'".$v;
    $row[]=$v;
   }
   fputcsv($stream,$row);
  }
  $page++;
 }while(count($posts)===200);
 fclose($stream);exit;
});
