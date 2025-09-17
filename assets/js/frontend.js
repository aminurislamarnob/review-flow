/**
 * Frontend JavaScript for AI Product Review Generator
 */

(function($) {
    'use strict';

    class AIReviewGenerator {
        constructor() {
            this.form = $('#ai-review-form');
            this.resultContainer = $('#ai-review-result');
            this.messagesContainer = $('#ai-review-messages');
            this.generateBtn = $('#generate-review-btn');
            this.submitForm = $('#submit-review-form');
            this.submitBtn = $('#submit-review-btn');
            
            this.init();
        }

        init() {
            this.bindEvents();
            // Debug: Log product ID
            console.log('AI Review Generator initialized with Product ID:', aiPrgAjax.product_id);
        }

        bindEvents() {
            // Generate review form submission
            this.form.on('submit', (e) => {
                e.preventDefault();
                this.generateReview();
            });

            // Edit review button
            $(document).on('click', '#edit-review-btn', () => {
                this.editReview();
            });

            // Regenerate review button
            $(document).on('click', '#regenerate-review-btn', () => {
                this.regenerateReview();
            });

            // Submit review form
            this.submitForm.on('submit', (e) => {
                e.preventDefault();
                this.submitReview();
            });

            // Cancel submit button
            $(document).on('click', '#cancel-submit-btn', () => {
                this.cancelSubmit();
            });

            // Star rating interaction
            $(document).on('click', '.ai-prg-rating .star', function() {
                const rating = $(this).prev('input').val();
                $(this).closest('.ai-prg-rating').find('.star').removeClass('active');
                $(this).addClass('active').prevAll('.star').addClass('active');
                $(this).prev('input').prop('checked', true);
            });

            // Modal functionality (if using modal)
            $(document).on('click', '#open-ai-review-modal', () => {
                $('#ai-review-modal').show();
            });

            $(document).on('click', '.ai-prg-modal-close', () => {
                $('#ai-review-modal').hide();
            });

            $(document).on('click', '#ai-review-modal', (e) => {
                if (e.target.id === 'ai-review-modal') {
                    $('#ai-review-modal').hide();
                }
            });
        }

        generateReview() {
            const formData = this.form.serialize();
            const productId = aiPrgAjax.product_id;

            if (!productId) {
                this.showMessage('Error: Product ID not found', 'error');
                return;
            }

            this.setLoading(true, this.generateBtn);

            $.ajax({
                url: aiPrgAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'generate_ai_review',
                    product_id: productId,
                    nonce: aiPrgAjax.nonce,
                    ...this.form.serializeArray().reduce((obj, item) => {
                        obj[item.name] = item.value;
                        return obj;
                    }, {})
                },
                success: (response) => {
                    if (response.success) {
                        this.displayGeneratedReview(response.data.review);
                        this.showMessage(response.data.message, 'success');
                    } else {
                        this.showMessage(response.data || aiPrgAjax.strings.error, 'error');
                    }
                },
                error: (xhr, status, error) => {
                    this.showMessage(aiPrgAjax.strings.error, 'error');
                    console.error('AI Review Generation Error:', error);
                },
                complete: () => {
                    this.setLoading(false, this.generateBtn);
                }
            });
        }

        displayGeneratedReview(reviewText) {
            $('#generated-review-text').html(this.formatReviewText(reviewText));
            this.resultContainer.show();
            this.submitForm.hide();
            
            // Scroll to result
            $('html, body').animate({
                scrollTop: this.resultContainer.offset().top - 100
            }, 500);
        }

        formatReviewText(text) {
            // Convert line breaks to HTML
            return text.replace(/\n/g, '<br>');
        }

        editReview() {
            const reviewText = $('#generated-review-text').text();
            $('#final-review-content').val(reviewText);
            this.submitForm.show();
            
            // Scroll to submit form
            $('html, body').animate({
                scrollTop: this.submitForm.offset().top - 100
            }, 500);
        }

        regenerateReview() {
            this.generateReview();
        }

        submitReview() {
            const formData = this.submitForm.serialize();
            const productId = aiPrgAjax.product_id;

            if (!productId) {
                this.showMessage('Error: Product ID not found', 'error');
                return;
            }

            // Validate required fields
            const rating = $('input[name="rating"]:checked').val();
            const reviewContent = $('#final-review-content').val().trim();

            if (!rating) {
                this.showMessage('Please select a rating', 'error');
                return;
            }

            if (!reviewContent) {
                this.showMessage('Please enter review content', 'error');
                return;
            }

            this.setLoading(true, this.submitBtn);

            $.ajax({
                url: aiPrgAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'submit_ai_review',
                    product_id: productId,
                    nonce: aiPrgAjax.nonce,
                    rating: rating,
                    review_content: reviewContent,
                    review_title: $('#review-title').val()
                },
                success: (response) => {
                    if (response.success) {
                        this.showMessage(aiPrgAjax.strings.submit_success, 'success');
                        this.resetForm();
                        
                        // Reload page after 2 seconds to show the new review
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        this.showMessage(response.data || aiPrgAjax.strings.submit_error, 'error');
                    }
                },
                error: (xhr, status, error) => {
                    this.showMessage(aiPrgAjax.strings.submit_error, 'error');
                    console.error('Review Submission Error:', error);
                },
                complete: () => {
                    this.setLoading(false, this.submitBtn);
                }
            });
        }

        cancelSubmit() {
            this.submitForm.hide();
        }

        resetForm() {
            this.form[0].reset();
            this.resultContainer.hide();
            this.submitForm.hide();
            this.messagesContainer.empty();
        }

        setLoading(loading, button) {
            if (loading) {
                button.find('.btn-text').hide();
                button.find('.btn-loading').show();
                button.prop('disabled', true);
            } else {
                button.find('.btn-text').show();
                button.find('.btn-loading').hide();
                button.prop('disabled', false);
            }
        }

        showMessage(message, type) {
            const messageClass = type === 'error' ? 'ai-prg-error' : 'ai-prg-success';
            const messageHtml = `<div class="${messageClass}"><p>${message}</p></div>`;
            
            this.messagesContainer.html(messageHtml);
            
            // Auto-hide success messages after 5 seconds
            if (type === 'success') {
                setTimeout(() => {
                    this.messagesContainer.empty();
                }, 5000);
            }
        }

    }

    // Initialize when document is ready
    $(document).ready(function() {
        if ($('#ai-review-generator').length) {
            new AIReviewGenerator();
        }
    });

    // Handle WooCommerce AJAX updates
    $(document.body).on('updated_wc_div', function() {
        if ($('#ai-review-generator').length && !window.aiReviewGeneratorInstance) {
            window.aiReviewGeneratorInstance = new AIReviewGenerator();
        }
    });

})(jQuery);
