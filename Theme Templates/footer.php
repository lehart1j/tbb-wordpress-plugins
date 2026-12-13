<?php
/**
 * The template for displaying the footer.
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package Astra
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?>
<?php astra_content_bottom(); ?>
	</div> <!-- ast-container -->
	</div><!-- #content -->
<?php 
	astra_content_after();
		
	astra_footer_before();
		
	astra_footer();
		
	astra_footer_after(); 
?>
	</div><!-- #page -->
<?php 
	astra_body_bottom();    
	wp_footer(); 
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css">

<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
	</body>
<script>
	jQuery(document).ready(function($) {
		jQuery('#menu-balance-zone').find('.menu-item-has-children>a.menu-link').click(function(){
		var isActive = jQuery(this).hasClass("activet");
		jQuery('.menu-item-has-children>a.menu-link').removeClass('activet')
		if (!isActive) {
			jQuery(this).toggleClass('activet');
		}
			
		jQuery(this).next().slideToggle('fast');
			jQuery("ul.sub-menu").not(jQuery(this).next()).slideUp('fast');
		});



	});

</script>

<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function() {
        // Simulate checking the checkbox
        const checkbox = document.querySelector('input[name="userdata[welcome]"]');
        checkbox.checked = true;
    });
</script>


<?php if (is_page( 'account' )) { ?>
	<script>
	jQuery(document).ready(function($) {

     jQuery('.account_form .elementor-shortcode .mepr_error').parent().addClass('cancel-message-show');
     jQuery('.account_form .elementor-shortcode .mepr_updated').parent().addClass('cancel-message-show');
  


	});

</script>

<?php  } ?>
</html>
