<?php
/**
 * Admin Settings Template
 */

if (!defined('ABSPATH')) {
    exit;
}

// Handle form submission
if (isset($_POST['submit'])) {
    update_option('ai_prg_api_platform', sanitize_text_field($_POST['ai_prg_api_platform']));
    update_option('ai_prg_openai_api_key', sanitize_text_field($_POST['ai_prg_openai_api_key']));
    update_option('ai_prg_gemini_api_key', sanitize_text_field($_POST['ai_prg_gemini_api_key']));
    update_option('ai_prg_enabled', isset($_POST['ai_prg_enabled']) ? 1 : 0);
    update_option('ai_prg_review_length', sanitize_text_field($_POST['ai_prg_review_length']));
    update_option('ai_prg_review_tone', sanitize_text_field($_POST['ai_prg_review_tone']));
    update_option('ai_prg_custom_prompt', sanitize_textarea_field($_POST['ai_prg_custom_prompt']));
    update_option('ai_prg_require_login', isset($_POST['ai_prg_require_login']) ? 1 : 0);
    
    echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'ai-product-review-generator') . '</p></div>';
}

// Get current settings
$api_platform = get_option('ai_prg_api_platform', 'chatgpt');
$openai_api_key = get_option('ai_prg_openai_api_key', '');
$gemini_api_key = get_option('ai_prg_gemini_api_key', '');
$enabled = get_option('ai_prg_enabled', 1);
$review_length = get_option('ai_prg_review_length', 'medium');
$review_tone = get_option('ai_prg_review_tone', 'balanced');
$custom_prompt = get_option('ai_prg_custom_prompt', '');
$require_login = get_option('ai_prg_require_login', 1);
?>

<div class="wrap">
    <h1><?php _e('AI Product Review Generator Settings', 'ai-product-review-generator'); ?></h1>
    
    <form method="post" action="">
        <?php wp_nonce_field('ai_prg_settings', 'ai_prg_nonce'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="ai_prg_enabled"><?php _e('Enable Plugin', 'ai-product-review-generator'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="ai_prg_enabled" name="ai_prg_enabled" value="1" <?php checked($enabled, 1); ?>>
                    <label for="ai_prg_enabled"><?php _e('Enable AI review generation on product pages', 'ai-product-review-generator'); ?></label>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="ai_prg_api_platform"><?php _e('AI Platform', 'ai-product-review-generator'); ?></label>
                </th>
                <td>
                    <select id="ai_prg_api_platform" name="ai_prg_api_platform" onchange="toggleApiKeyFields()">
                        <option value="chatgpt" <?php selected($api_platform, 'chatgpt'); ?>>
                            <?php _e('ChatGPT (OpenAI) - Pay-per-use', 'ai-product-review-generator'); ?>
                        </option>
                        <option value="gemini" <?php selected($api_platform, 'gemini'); ?>>
                            <?php _e('Gemini (Google) - Free tier available', 'ai-product-review-generator'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php _e('Choose your preferred AI platform. Gemini offers a generous free tier, while ChatGPT provides high-quality results with pay-per-use pricing.', 'ai-product-review-generator'); ?>
                    </p>
                </td>
            </tr>
            
            <tr id="openai-key-row" style="<?php echo $api_platform === 'gemini' ? 'display: none;' : ''; ?>">
                <th scope="row">
                    <label for="ai_prg_openai_api_key"><?php _e('OpenAI API Key', 'ai-product-review-generator'); ?></label>
                </th>
                <td>
                    <input type="password" id="ai_prg_openai_api_key" name="ai_prg_openai_api_key" value="<?php echo esc_attr($openai_api_key); ?>" class="regular-text">
                    <p class="description">
                        <?php _e('Get your API key from', 'ai-product-review-generator'); ?> 
                        <a href="https://platform.openai.com/api-keys" target="_blank"><?php _e('OpenAI Platform', 'ai-product-review-generator'); ?></a>
                        <br>
                        <strong><?php _e('Important:', 'ai-product-review-generator'); ?></strong> 
                        <?php _e('Make sure you have sufficient credits in your OpenAI account. The API uses a pay-per-use model.', 'ai-product-review-generator'); ?>
                    </p>
                    <?php if ($openai_api_key && $api_platform === 'chatgpt'): ?>
                        <button type="button" id="test-chatgpt-api" class="button"><?php _e('Test ChatGPT Connection', 'ai-product-review-generator'); ?></button>
                        <span id="chatgpt-test-result"></span>
                    <?php endif; ?>
                </td>
            </tr>
            
            <tr id="gemini-key-row" style="<?php echo $api_platform === 'chatgpt' ? 'display: none;' : ''; ?>">
                <th scope="row">
                    <label for="ai_prg_gemini_api_key"><?php _e('Gemini API Key', 'ai-product-review-generator'); ?></label>
                </th>
                <td>
                    <input type="password" id="ai_prg_gemini_api_key" name="ai_prg_gemini_api_key" value="<?php echo esc_attr($gemini_api_key); ?>" class="regular-text">
                    <p class="description">
                        <?php _e('Get your API key from', 'ai-product-review-generator'); ?> 
                        <a href="https://makersuite.google.com/app/apikey" target="_blank"><?php _e('Google AI Studio', 'ai-product-review-generator'); ?></a>
                        <br>
                        <strong><?php _e('Free Tier:', 'ai-product-review-generator'); ?></strong> 
                        <?php _e('Gemini offers generous free usage limits. Perfect for testing and moderate usage.', 'ai-product-review-generator'); ?>
                        <br>
                        <strong><?php _e('Rate Limits:', 'ai-product-review-generator'); ?></strong> 
                        <?php _e('Free tier has strict rate limits (5 requests/minute). If you hit limits, wait 1-2 minutes before retrying.', 'ai-product-review-generator'); ?>
                    </p>
                    <?php if ($gemini_api_key && $api_platform === 'gemini'): ?>
                        <button type="button" id="test-gemini-api" class="button"><?php _e('Test Gemini Connection', 'ai-product-review-generator'); ?></button>
                        <span id="gemini-test-result"></span>
                    <?php endif; ?>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="ai_prg_require_login"><?php _e('Require Login', 'ai-product-review-generator'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="ai_prg_require_login" name="ai_prg_require_login" value="1" <?php checked($require_login, 1); ?>>
                    <label for="ai_prg_require_login"><?php _e('Require users to be logged in to generate reviews', 'ai-product-review-generator'); ?></label>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="ai_prg_review_length"><?php _e('Default Review Length', 'ai-product-review-generator'); ?></label>
                </th>
                <td>
                    <select id="ai_prg_review_length" name="ai_prg_review_length">
                        <option value="short" <?php selected($review_length, 'short'); ?>><?php _e('Short (100-200 words)', 'ai-product-review-generator'); ?></option>
                        <option value="medium" <?php selected($review_length, 'medium'); ?>><?php _e('Medium (200-400 words)', 'ai-product-review-generator'); ?></option>
                        <option value="long" <?php selected($review_length, 'long'); ?>><?php _e('Long (400-600 words)', 'ai-product-review-generator'); ?></option>
                    </select>
                    <p class="description"><?php _e('Default length for generated reviews', 'ai-product-review-generator'); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="ai_prg_review_tone"><?php _e('Default Review Tone', 'ai-product-review-generator'); ?></label>
                </th>
                <td>
                    <select id="ai_prg_review_tone" name="ai_prg_review_tone">
                        <option value="positive" <?php selected($review_tone, 'positive'); ?>><?php _e('Positive', 'ai-product-review-generator'); ?></option>
                        <option value="balanced" <?php selected($review_tone, 'balanced'); ?>><?php _e('Balanced', 'ai-product-review-generator'); ?></option>
                        <option value="critical" <?php selected($review_tone, 'critical'); ?>><?php _e('Critical', 'ai-product-review-generator'); ?></option>
                    </select>
                    <p class="description"><?php _e('Default tone for generated reviews', 'ai-product-review-generator'); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="ai_prg_custom_prompt"><?php _e('Custom Prompt', 'ai-product-review-generator'); ?></label>
                </th>
                <td>
                    <textarea id="ai_prg_custom_prompt" name="ai_prg_custom_prompt" rows="8" cols="50" class="large-text"><?php echo esc_textarea($custom_prompt); ?></textarea>
                    <p class="description">
                        <?php _e('Custom prompt for AI review generation. Leave empty to use default prompt.', 'ai-product-review-generator'); ?>
                        <br>
                        <strong><?php _e('Available variables:', 'ai-product-review-generator'); ?></strong>
                        <code>{product_name}</code>, <code>{product_description}</code>, <code>{product_price}</code>, <code>{user_input}</code>
                    </p>
                </td>
            </tr>
        </table>
        
        <?php submit_button(); ?>
    </form>
    
    <div class="ai-prg-admin-info">
        <h2><?php _e('Usage Instructions', 'ai-product-review-generator'); ?></h2>
        <ol>
            <li><?php _e('Get your OpenAI API key from OpenAI Platform', 'ai-product-review-generator'); ?></li>
            <li><?php _e('Enter the API key in the field above', 'ai-product-review-generator'); ?></li>
            <li><?php _e('Configure your preferred default settings', 'ai-product-review-generator'); ?></li>
            <li><?php _e('The AI review generator will appear on product pages', 'ai-product-review-generator'); ?></li>
            <li><?php _e('Customers can input their experience and generate reviews', 'ai-product-review-generator'); ?></li>
        </ol>
        
        <h3><?php _e('Features', 'ai-product-review-generator'); ?></h3>
        <ul>
            <li><?php _e('AI-powered review generation using ChatGPT', 'ai-product-review-generator'); ?></li>
            <li><?php _e('Customizable review length and tone', 'ai-product-review-generator'); ?></li>
            <li><?php _e('Integration with WooCommerce review system', 'ai-product-review-generator'); ?></li>
            <li><?php _e('User-friendly interface', 'ai-product-review-generator'); ?></li>
            <li><?php _e('Review editing and regeneration options', 'ai-product-review-generator'); ?></li>
        </ul>
        
        <h3><?php _e('Troubleshooting', 'ai-product-review-generator'); ?></h3>
        <div class="ai-prg-help">
            <h4><?php _e('Common Issues', 'ai-product-review-generator'); ?></h4>
            <ul>
                <li><strong><?php _e('ChatGPT - API Quota Exceeded:', 'ai-product-review-generator'); ?></strong> 
                    <?php _e('Add credits to your OpenAI account at', 'ai-product-review-generator'); ?> 
                    <a href="https://platform.openai.com/account/billing" target="_blank"><?php _e('OpenAI Billing', 'ai-product-review-generator'); ?></a>
                </li>
                <li><strong><?php _e('Gemini - API Quota Exceeded:', 'ai-product-review-generator'); ?></strong> 
                    <?php _e('Check your Google Cloud billing at', 'ai-product-review-generator'); ?> 
                    <a href="https://console.cloud.google.com/billing" target="_blank"><?php _e('Google Cloud Billing', 'ai-product-review-generator'); ?></a>
                </li>
                <li><strong><?php _e('Invalid API Key:', 'ai-product-review-generator'); ?></strong> 
                    <?php _e('Verify your API key is correct and has proper permissions', 'ai-product-review-generator'); ?>
                </li>
                <li><strong><?php _e('Rate Limiting:', 'ai-product-review-generator'); ?></strong> 
                    <?php _e('Wait a moment and try again if you hit rate limits', 'ai-product-review-generator'); ?>
                    <br>
                    <em><?php _e('Gemini Free Tier: 5 requests/minute. ChatGPT: Higher limits with paid credits.', 'ai-product-review-generator'); ?></em>
                </li>
                <li><strong><?php _e('Server Errors:', 'ai-product-review-generator'); ?></strong> 
                    <?php _e('AI servers may be temporarily unavailable', 'ai-product-review-generator'); ?>
                </li>
            </ul>
            
            <h4><?php _e('Platform Comparison', 'ai-product-review-generator'); ?></h4>
            <table class="widefat">
                <thead>
                    <tr>
                        <th><?php _e('Feature', 'ai-product-review-generator'); ?></th>
                        <th><?php _e('ChatGPT (OpenAI)', 'ai-product-review-generator'); ?></th>
                        <th><?php _e('Gemini (Google)', 'ai-product-review-generator'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong><?php _e('Free Tier', 'ai-product-review-generator'); ?></strong></td>
                        <td><?php _e('Limited free credits', 'ai-product-review-generator'); ?></td>
                        <td><?php _e('Generous free usage', 'ai-product-review-generator'); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('Quality', 'ai-product-review-generator'); ?></strong></td>
                        <td><?php _e('High quality, consistent', 'ai-product-review-generator'); ?></td>
                        <td><?php _e('Good quality, improving', 'ai-product-review-generator'); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('Speed', 'ai-product-review-generator'); ?></strong></td>
                        <td><?php _e('Fast response', 'ai-product-review-generator'); ?></td>
                        <td><?php _e('Fast response', 'ai-product-review-generator'); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('Cost', 'ai-product-review-generator'); ?></strong></td>
                        <td><?php _e('~$0.01-0.05 per review', 'ai-product-review-generator'); ?></td>
                        <td><?php _e('Free tier available', 'ai-product-review-generator'); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleApiKeyFields() {
    var platform = document.getElementById('ai_prg_api_platform').value;
    var openaiRow = document.getElementById('openai-key-row');
    var geminiRow = document.getElementById('gemini-key-row');
    
    if (platform === 'chatgpt') {
        openaiRow.style.display = '';
        geminiRow.style.display = 'none';
    } else {
        openaiRow.style.display = 'none';
        geminiRow.style.display = '';
    }
}

jQuery(document).ready(function($) {
    // Test ChatGPT API
    $('#test-chatgpt-api').on('click', function() {
        var button = $(this);
        var result = $('#chatgpt-test-result');
        
        button.prop('disabled', true).text('<?php _e('Testing...', 'ai-product-review-generator'); ?>');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'test_chatgpt_api',
                nonce: '<?php echo wp_create_nonce('ai_prg_test_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
                } else {
                    result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
                }
            },
            error: function() {
                result.html('<span style="color: red;">✗ <?php _e('Connection test failed', 'ai-product-review-generator'); ?></span>');
            },
            complete: function() {
                button.prop('disabled', false).text('<?php _e('Test ChatGPT Connection', 'ai-product-review-generator'); ?>');
            }
        });
    });
    
    // Test Gemini API
    $('#test-gemini-api').on('click', function() {
        var button = $(this);
        var result = $('#gemini-test-result');
        
        button.prop('disabled', true).text('<?php _e('Testing...', 'ai-product-review-generator'); ?>');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'test_gemini_api',
                nonce: '<?php echo wp_create_nonce('ai_prg_test_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
                } else {
                    result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
                }
            },
            error: function() {
                result.html('<span style="color: red;">✗ <?php _e('Connection test failed', 'ai-product-review-generator'); ?></span>');
            },
            complete: function() {
                button.prop('disabled', false).text('<?php _e('Test Gemini Connection', 'ai-product-review-generator'); ?>');
            }
        });
    });
});
</script>
