<?php
/**
 * Plugin Name: AI Content Assistant
 * Description: An AI-powered tool for content generation and SEO.
 * Version: 1.0
 * Author: Your Name
 * License: GPL2
 */

if ( !defined( 'ABSPATH' ) ) {
    exit; 
}

add_action( 'admin_menu', 'aica_register_menu' );
function aica_register_menu() {
    add_menu_page(
        'AI Assistant',
        'AI Assistant',
        'manage_options',
        'ai-content-assistant',
        'aica_main_page_html',
        'dashicons-robot',
        20
    );
}

function aica_main_page_html() {
    $saved_key = get_option('aica_api_key', '');
    ?>
    <div class="wrap">
        <h1>AI Content Assistant</h1>
        <div class="card" style="max-width: 800px; padding: 20px; margin-bottom: 20px; border-left: 4px solid #0073aa;">
            <h3>API Settings</h3>
            <input type="password" id="aica_key_input" value="<?php echo esc_attr($saved_key); ?>" placeholder="Enter Gemini API Key" style="width: 70%;">
            <button id="save_key_btn" class="button">Save Key</button>
            <p class="description">Your key is stored securely in your WordPress database.</p>
        </div>

        <div class="card" style="max-width: 800px; padding: 20px; margin-bottom: 20px;">
            <div style="display:flex; gap: 20px; margin-bottom: 15px;">
                <div style="flex:1;">
                    <label><strong>Tone:</strong></label>
                    <select id="ai_tone" style="width:100%"><option value="professional">Professional</option><option value="casual">Casual</option></select>
                </div>
                <div style="flex:2;">
                    <label><strong>Topic:</strong></label>
                    <input type="text" id="user_prompt" style="width:100%" placeholder="e.g. Why PHP is still relevant in 2026">
                </div>
            </div>
            <button id="generate_button" class="button button-primary">Generate Content</button>
        </div>

        <div id="editor_container" style="display:none; max-width: 800px;">
            <h3>Edit & Review Content</h3>
            <?php 
                // This renders the actual WordPress editor
                wp_editor('', 'aica_live_editor', array(
                    'textarea_rows' => 30,
                    'editor_height' => 500,
                    'media_buttons' => false,
                    'tinymce'       => array(
                        'autoresize_min_height' => 400,
                        'autoresize_max_height' => 800,
                    ),
                    'quicktags'     => true
                )); 
            ?>
            
            <div id="aica_action_bar" style="margin-top: 20px; padding: 15px; background: #f0f6fb; border: 1px solid #0073aa;">
                <button id="create_post_btn" class="button button-primary">Create WordPress Draft</button>
                <span id="post_status_msg" style="margin-left:10px;"></span>
            </div>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        $('#generate_button').on('click', function() {
            var prompt = $('#user_prompt').val();
            var btn = $(this);
            
            btn.text('AI is writing...').prop('disabled', true);

            $.post(ajaxurl, {
                action: 'aica_get_ai_content',
                user_prompt: prompt,
                selected_tone: $('#ai_tone').val()
            }, function(response) {
                if(response.success) {
                    if (typeof tinyMCE !== 'undefined' && tinyMCE.get('aica_live_editor')) {
                        tinyMCE.get('aica_live_editor').setContent(response.data);
                    } else {
                        $('#aica_live_editor').val(response.data);
                    }
                    
                    $('#editor_container').fadeIn();
                }
                btn.text('Generate Content').prop('disabled', false);
            });
        });
        $('#create_post_btn').on('click', function() {
            var editorContent;
            if (typeof tinyMCE !== 'undefined' && tinyMCE.get('aica_live_editor')) {
                editorContent = tinyMCE.get('aica_live_editor').getContent();
            } else {
                editorContent = $('#aica_live_editor').val();
            }

            $.post(ajaxurl, {
                action: 'aica_create_draft',
                post_content: editorContent,
                post_title: "AI Draft: " + $('#user_prompt').val()
            }, function(response) {
                if(response.success) {
                    $('#post_status_msg').html('✅ Done! <a href="post.php?post='+response.data+'&action=edit">Edit Post</a>');
                }
            });
        });
    });
    </script>
    <?php
}
add_action( 'wp_ajax_aica_save_key', 'aica_handle_save_key' );
function aica_handle_save_key() {
    update_option('aica_api_key', sanitize_text_field($_POST['api_key']));
    wp_send_json_success();
}

add_action( 'wp_ajax_aica_get_ai_content', 'aica_handle_ajax_request' );
function aica_handle_ajax_request() {
    $user_input = sanitize_text_field($_POST['user_prompt']);
    $tone = sanitize_text_field($_POST['selected_tone']);
    $api_key = get_option('aica_api_key');

    $system_instruction = "Return ONLY valid HTML. Use <h2>, <h3>, <p>, and <ul>. Tone: $tone. Request: ";
    $api_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $api_key;
    
    $response = wp_remote_post( $api_url, [
        'headers' => [ 'Content-Type' => 'application/json' ],
        'body'    => json_encode(['contents' => [['parts' => [['text' => $system_instruction . $user_input]]]]]),
        'timeout' => 30,
    ]);

    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    $ai_text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

    $ai_text = preg_replace('/### (.*?)\n/', '<h3>$1</h3>', $ai_text);
    $ai_text = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $ai_text);
    wp_send_json_success( wpautop($ai_text) );
}

add_action( 'wp_ajax_aica_create_draft', 'aica_handle_create_draft' );
function aica_handle_create_draft() {
    $post_id = wp_insert_post([
        'post_title'   => sanitize_text_field($_POST['post_title']),
        'post_content' => $_POST['post_content'],
        'post_status'  => 'draft',
        'post_type'    => 'post'
    ]);
    wp_send_json_success( $post_id );
}