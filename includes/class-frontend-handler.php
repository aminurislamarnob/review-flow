<?php
/**
 * Frontend Handler Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_PRG_Frontend_Handler {
    
    /**
     * Display the AI review generator interface
     */
    public function display_review_generator() {
        global $product;
        
        if (!$product || !get_option('ai_prg_enabled')) {
            return;
        }
        
        ?>
        <div id="ai-review-generator" class="ai-prg-container" data-product-id="<?php echo esc_attr($product->get_id()); ?>">
            <div class="ai-prg-header">
                <h3><?php _e('Generate AI-Powered Review', 'ai-product-review-generator'); ?></h3>
                <p><?php _e('Tell us about your experience with this product and we\'ll help you write a comprehensive review.', 'ai-product-review-generator'); ?></p>
                <?php if (defined('WP_DEBUG') && WP_DEBUG): ?>
                    <p style="font-size: 12px; color: #666;">Debug: Product ID = <?php echo esc_html($product->get_id()); ?></p>
                <?php endif; ?>
            </div>
            
            <form id="ai-review-form" class="ai-prg-form">
                <div class="ai-prg-form-group">
                    <label for="user-input"><?php _e('Your Experience', 'ai-product-review-generator'); ?></label>
                    <textarea 
                        id="user-input" 
                        name="user_input" 
                        placeholder="<?php _e('Describe your experience with this product. What did you like? What didn\'t work well? How does it compare to your expectations?', 'ai-product-review-generator'); ?>"
                        required
                        rows="4"
                    ></textarea>
                </div>
                
                <div class="ai-prg-form-row">
                    <div class="ai-prg-form-group">
                        <label for="review-length"><?php _e('Review Length', 'ai-product-review-generator'); ?></label>
                        <select id="review-length" name="review_length">
                            <option value="short"><?php _e('Short (100-200 words)', 'ai-product-review-generator'); ?></option>
                            <option value="medium" selected><?php _e('Medium (200-400 words)', 'ai-product-review-generator'); ?></option>
                            <option value="long"><?php _e('Long (400-600 words)', 'ai-product-review-generator'); ?></option>
                        </select>
                    </div>
                    
                    <div class="ai-prg-form-group">
                        <label for="review-tone"><?php _e('Review Tone', 'ai-product-review-generator'); ?></label>
                        <select id="review-tone" name="review_tone">
                            <option value="positive"><?php _e('Positive', 'ai-product-review-generator'); ?></option>
                            <option value="balanced" selected><?php _e('Balanced', 'ai-product-review-generator'); ?></option>
                            <option value="critical"><?php _e('Critical', 'ai-product-review-generator'); ?></option>
                        </select>
                    </div>
                </div>
                
                <div class="ai-prg-form-actions">
                    <button type="submit" id="generate-review-btn" class="ai-prg-btn ai-prg-btn-primary">
                        <span class="btn-text"><?php _e('Generate Review', 'ai-product-review-generator'); ?></span>
                        <span class="btn-loading" style="display: none;">
                            <span class="spinner"></span>
                            <?php _e('Generating...', 'ai-product-review-generator'); ?>
                        </span>
                    </button>
                </div>
            </form>
            
            <div id="ai-review-result" class="ai-prg-result" style="display: none;">
                <div class="ai-prg-result-header">
                    <h4><?php _e('Generated Review', 'ai-product-review-generator'); ?></h4>
                    <div class="ai-prg-result-actions">
                        <button type="button" id="edit-review-btn" class="ai-prg-btn ai-prg-btn-secondary">
                            <?php _e('Edit', 'ai-product-review-generator'); ?>
                        </button>
                        <button type="button" id="regenerate-review-btn" class="ai-prg-btn ai-prg-btn-secondary">
                            <?php _e('Regenerate', 'ai-product-review-generator'); ?>
                        </button>
                    </div>
                </div>
                
                <div class="ai-prg-review-content">
                    <div id="generated-review-text"></div>
                </div>
                
                <form id="submit-review-form" class="ai-prg-submit-form" style="display: none;">
                    <div class="ai-prg-form-group">
                        <label for="review-title"><?php _e('Review Title (Optional)', 'ai-product-review-generator'); ?></label>
                        <input type="text" id="review-title" name="review_title" placeholder="<?php _e('Give your review a title...', 'ai-product-review-generator'); ?>">
                    </div>
                    
                    <div class="ai-prg-form-group">
                        <label for="review-rating"><?php _e('Rating', 'ai-product-review-generator'); ?> <span class="required">*</span></label>
                        <div class="ai-prg-rating">
                            <input type="radio" id="rating-5" name="rating" value="5">
                            <label for="rating-5" class="star">★</label>
                            <input type="radio" id="rating-4" name="rating" value="4">
                            <label for="rating-4" class="star">★</label>
                            <input type="radio" id="rating-3" name="rating" value="3">
                            <label for="rating-3" class="star">★</label>
                            <input type="radio" id="rating-2" name="rating" value="2">
                            <label for="rating-2" class="star">★</label>
                            <input type="radio" id="rating-1" name="rating" value="1">
                            <label for="rating-1" class="star">★</label>
                        </div>
                    </div>
                    
                    <div class="ai-prg-form-group">
                        <label for="final-review-content"><?php _e('Review Content', 'ai-product-review-generator'); ?> <span class="required">*</span></label>
                        <textarea id="final-review-content" name="review_content" rows="6" required></textarea>
                    </div>
                    
                    <div class="ai-prg-form-actions">
                        <button type="submit" id="submit-review-btn" class="ai-prg-btn ai-prg-btn-success">
                            <span class="btn-text"><?php _e('Submit Review', 'ai-product-review-generator'); ?></span>
                            <span class="btn-loading" style="display: none;">
                                <span class="spinner"></span>
                                <?php _e('Submitting...', 'ai-product-review-generator'); ?>
                            </span>
                        </button>
                        <button type="button" id="cancel-submit-btn" class="ai-prg-btn ai-prg-btn-secondary">
                            <?php _e('Cancel', 'ai-product-review-generator'); ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <div id="ai-review-messages" class="ai-prg-messages"></div>
        </div>
        <?php
    }
    
    /**
     * Display review generator in a modal (alternative method)
     */
    public function display_review_generator_modal() {
        global $product;
        
        if (!$product || !get_option('ai_prg_enabled')) {
            return;
        }
        
        ?>
        <div id="ai-review-modal" class="ai-prg-modal" style="display: none;">
            <div class="ai-prg-modal-content">
                <div class="ai-prg-modal-header">
                    <h3><?php _e('Generate AI-Powered Review', 'ai-product-review-generator'); ?></h3>
                    <button type="button" class="ai-prg-modal-close">&times;</button>
                </div>
                
                <div class="ai-prg-modal-body">
                    <?php $this->display_review_generator(); ?>
                </div>
            </div>
        </div>
        
        <button type="button" id="open-ai-review-modal" class="ai-prg-btn ai-prg-btn-primary">
            <?php _e('Generate AI Review', 'ai-product-review-generator'); ?>
        </button>
        <?php
    }
    
    /**
     * Get product information for AI processing
     */
    public function get_product_info($product_id) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return false;
        }
        
        return array(
            'id' => $product_id,
            'name' => $product->get_name(),
            'description' => $product->get_description(),
            'short_description' => $product->get_short_description(),
            'price' => $product->get_price(),
            'categories' => wp_get_post_terms($product_id, 'product_cat', array('fields' => 'names')),
            'attributes' => $product->get_attributes(),
            'images' => $product->get_gallery_image_ids(),
        );
    }
    
    /**
     * Check if user can generate reviews
     */
    public function can_generate_review() {
        // Check if plugin is enabled
        if (!get_option('ai_prg_enabled')) {
            return false;
        }
        
        // Check if API key is configured
        if (!get_option('ai_prg_gemini_api_key')) {
            return false;
        }
        
        // Check if user is logged in (optional - can be configured)
        $require_login = get_option('ai_prg_require_login', true);
        if ($require_login && !is_user_logged_in()) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Display error message
     */
    public function display_error($message) {
        ?>
        <div class="ai-prg-error">
            <p><?php echo esc_html($message); ?></p>
        </div>
        <?php
    }
    
    /**
     * Display success message
     */
    public function display_success($message) {
        ?>
        <div class="ai-prg-success">
            <p><?php echo esc_html($message); ?></p>
        </div>
        <?php
    }
}
