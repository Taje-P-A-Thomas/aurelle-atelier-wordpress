<?php
/**
 * Plugin Name: Aurelle Atelier
 * Description: Scent Finder quiz, fragrance notes on product pages, and a moderated customer reviews wall for Aurelle Scents.
 * Version: 1.0.0
 * Author: Taje Thomas
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Aurelle_Atelier {

	/** Scent profiles by product ID: [for, families[], occasions[], family label, top, heart, base]. */
	const PROFILES = array(
		572 => array( 'him', array( 'woody', 'fresh' ), array( 'everyday' ), 'Woody aromatic', 'Bergamot, green apple', 'Violet leaf, sage', 'Cedarwood, amber' ),
		548 => array( 'him', array( 'fresh', 'spicy' ), array( 'everyday', 'night' ), 'Fresh spicy', 'Grapefruit, apple', 'Lavender, cardamom', 'Cedar, vetiver' ),
		497 => array( 'him', array( 'spicy', 'sweet' ), array( 'night' ), 'Amber lavender', 'Lavender, lemon', 'Vanilla, smoky wood', 'Amber, patchouli' ),
		495 => array( 'him', array( 'spicy', 'woody' ), array( 'night', 'gift', 'event' ), 'Oud amber', 'Saffron, citrus', 'Oud, rose', 'Leather, amber' ),
		492 => array( 'her', array( 'sweet', 'floral' ), array( 'everyday', 'night' ), 'Fruity floral', 'Red cherry, pear', 'Rose, peony', 'Vanilla, soft musk' ),
		478 => array( 'either', array( 'floral', 'sweet' ), array( 'everyday', 'event' ), 'Solar floral', 'Bergamot, cardamom', 'Ylang-ylang, jasmine', 'Coconut, amber, benzoin' ),
		474 => array( 'him', array( 'fresh' ), array( 'everyday' ), 'Fresh citrus', 'Lemon, mint', 'Aquatic notes, pepper', 'Vetiver, amber' ),
		339 => array( 'her', array( 'fresh', 'floral' ), array( 'everyday', 'gift' ), 'Citrus floral', 'Sicilian lemon, apple', 'Jasmine, white rose', 'Cedar, musk' ),
		330 => array( 'either', array( 'woody', 'spicy' ), array( 'event', 'night', 'gift' ), 'Oriental woody', 'Saffron, bergamot', 'Rose, oud', 'Amber, sandalwood' ),
	);
	const ATOMISER = 341;
	const LABELS   = array(
		'him'    => 'For him',
		'her'    => 'For her',
		'either' => 'Unisex',
	);

	public static function init() {
		add_shortcode( 'as_scent_finder', array( __CLASS__, 'finder' ) );
		add_shortcode( 'as_reviews', array( __CLASS__, 'reviews' ) );
		add_action( 'init', array( __CLASS__, 'cpt' ) );
		add_action(
			'wp_enqueue_scripts',
			function () {
				wp_register_style( 'as-atelier', false, array(), '1.0' );
				wp_register_script( 'as-atelier', false, array(), '1.0', true );
				if ( is_product() ) {
					self::assets();
				}
			}
		);
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'notes_panel' ), 25 );
		add_action( 'woocommerce_after_shop_loop_item_title', array( __CLASS__, 'loop_family' ), 4 );
		add_action( 'admin_post_nopriv_as_review', array( __CLASS__, 'handle_review' ) );
		add_action( 'admin_post_as_review', array( __CLASS__, 'handle_review' ) );
	}

	public static function cpt() {
		register_post_type(
			'as_review',
			array(
				'labels'       => array(
					'name'          => 'Customer reviews',
					'singular_name' => 'Review',
					'edit_item'     => 'Review',
					'not_found'     => 'No reviews yet',
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'custom-fields' ),
				'menu_icon'    => 'dashicons-star-filled',
			)
		);
		register_post_meta(
			'as_review',
			'rating',
			array(
				'type'          => 'integer',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => array( __CLASS__, 'can_edit_review' ),
			)
		);
		register_post_meta(
			'as_review',
			'scent',
			array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => array( __CLASS__, 'can_edit_review' ),
			)
		);
		register_post_meta(
			'as_review',
			'town',
			array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => array( __CLASS__, 'can_edit_review' ),
			)
		);
	}

	/**
	 * Only people who may edit a review can change its rating, scent or town.
	 *
	 * @param bool   $allowed  Whether the change is allowed so far.
	 * @param string $meta_key The meta key.
	 * @param int    $post_id  The review's ID.
	 * @return bool
	 */
	public static function can_edit_review( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', (int) $post_id );
	}

	private static function assets( $js = '' ) {
		wp_enqueue_style( 'as-atelier' );
		static $css_done = false;
		if ( ! $css_done ) {
			wp_add_inline_style( 'as-atelier', self::css() );
			$css_done = true;
		}
		if ( $js ) {
			wp_enqueue_script( 'as-atelier' );
			wp_add_inline_script( 'as-atelier', $js );
		}
	}

	/** Catalogue data for the finder. */
	private static function items() {
		$out = array();
		foreach ( self::PROFILES as $id => $p ) {
			$prod = wc_get_product( $id );
			if ( ! $prod || $prod->get_status() !== 'publish' ) {
				continue;
			}
			$out[] = array(
				'id'        => $id,
				'name'      => html_entity_decode( $prod->get_name(), ENT_QUOTES, 'UTF-8' ),
				'price'     => (float) $prod->get_price(),
				'priceHtml' => html_entity_decode( wp_strip_all_tags( wc_price( $prod->get_price() ) ) ),
				'url'       => get_permalink( $id ),
				'cart'      => esc_url_raw( add_query_arg( 'add-to-cart', $id, wc_get_cart_url() ) ),
				'img'       => (string) wp_get_attachment_image_url( $prod->get_image_id(), 'woocommerce_thumbnail' ),
				'for'       => $p[0],
				'fam'       => $p[1],
				'occ'       => $p[2],
				'label'     => $p[3],
				'notes'     => array( $p[4], $p[5], $p[6] ),
			);
		}
		return $out;
	}

	public static function notes_panel() {
		$p = self::PROFILES[ get_the_ID() ] ?? null;
		if ( ! $p ) {
			return;
		}
		echo '<div class="as-notes"><div class="as-notes-head"><span>' . esc_html( $p[3] ) . '</span><span>' . esc_html( self::LABELS[ $p[0] ] ) . '</span></div><ol>'
		. '<li><b>Top</b>' . esc_html( $p[4] ) . '</li><li><b>Heart</b>' . esc_html( $p[5] ) . '</li><li><b>Base</b>' . esc_html( $p[6] ) . '</li></ol>'
		. '<p>Want to carry it with you? Add a <a href="' . esc_url( get_permalink( self::ATOMISER ) ) . '">travel atomiser</a>.</p></div>';
	}

	public static function loop_family() {
		$p = self::PROFILES[ get_the_ID() ] ?? null;
		if ( $p ) {
			echo '<span class="as-fam">' . esc_html( $p[3] . ' · ' . self::LABELS[ $p[0] ] ) . '</span>';
		}
	}

	public static function finder() {
		$atom = wc_get_product( self::ATOMISER );
		$data = array(
			'items'  => self::items(),
			'labels' => self::LABELS,
			'atom'   => $atom ? array(
				'name'  => html_entity_decode( $atom->get_name(), ENT_QUOTES, 'UTF-8' ),
				'price' => html_entity_decode( wp_strip_all_tags( wc_price( $atom->get_price() ) ) ),
				'cart'  => esc_url_raw( add_query_arg( 'add-to-cart', self::ATOMISER, wc_get_cart_url() ) ),
			) : null,
		);
		self::assets( 'window.AS_FINDER=' . wp_json_encode( $data ) . ';' . self::finder_js() );
		$q = array(
			array( 'for', 'Who is the fragrance for?', array( array( 'him', 'Him' ), array( 'her', 'Her' ), array( 'either', 'Anyone (unisex is fine)' ) ) ),
			array( 'fam', 'Which scent sounds most like you?', array( array( 'fresh', 'Fresh & clean: citrus, sea breeze' ), array( 'floral', 'Floral: rose, jasmine, white flowers' ), array( 'sweet', 'Sweet & cosy: vanilla, fruit, coconut' ), array( 'spicy', 'Warm & spicy: amber, saffron, oud' ), array( 'woody', 'Woody & smoky: cedar, sandalwood' ) ) ),
			array( 'occ', 'When will it be worn most?', array( array( 'everyday', 'Every day, work and errands' ), array( 'night', 'Date nights and going out' ), array( 'event', 'Weddings and special events' ), array( 'gift', 'It’s a gift' ) ) ),
			array( 'budget', 'What’s your budget?', array( array( '60000', 'Under J$60,000' ), array( '130000', 'Up to J$130,000' ), array( '0', 'Treat yourself, no limit' ) ) ),
		);
		ob_start(); ?>
	<div class="as-finder" id="scent-finder">
		<div class="as-bar" aria-hidden="true"><i></i></div>
		<p class="as-count">Step <span>1</span> of <?php echo count( $q ); ?></p>
		<?php foreach ( $q as $i => $qq ) : ?>
		<fieldset class="as-q<?php echo $i ? '' : ' is-on'; ?>" data-key="<?php echo esc_attr( $qq[0] ); ?>">
			<legend><?php echo esc_html( $qq[1] ); ?></legend>
			<div class="as-opts">
			<?php
			foreach ( $qq[2] as $o ) :
				?>
				<button type="button" class="as-opt" data-v="<?php echo esc_attr( $o[0] ); ?>"><?php echo esc_html( $o[1] ); ?></button>
				<?php
			endforeach;
			?>
			</div>
			<?php
			if ( $i ) :
				?>
				<button type="button" class="as-back">&larr; Back</button>
				<?php
			endif;
			?>
		</fieldset>
		<?php endforeach; ?>
		<div class="as-result" aria-live="polite" hidden></div>
	</div>
		<?php
		return ob_get_clean();
	}

	private static function finder_js() {
		return <<<'JS'
(function(){var w=document.getElementById('scent-finder');if(!w)return;var D=window.AS_FINDER,steps=w.querySelectorAll('.as-q'),res=w.querySelector('.as-result'),bar=w.querySelector('.as-bar i'),cnt=w.querySelector('.as-count'),a={},at=0;
function e(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function go(i){at=i;[].forEach.call(steps,function(s,k){s.classList.toggle('is-on',k===i)});bar.style.width=(i/steps.length*100)+'%';cnt.hidden=i>=steps.length;cnt.querySelector('span').textContent=i+1}
function score(p){var s=0;if(a['for']!=='either'){if(p['for']===a['for'])s+=4;else if(p['for']==='either')s+=2;else return -99}else s+=p['for']==='either'?2:0;
var fi=p.fam.indexOf(a.fam);if(fi===0)s+=6;else if(fi>0)s+=3;if(p.occ.indexOf(a.occ)>-1)s+=2;var b=+a.budget;if(b){if(p.price<=b)s+=2;else s-=4}return s}
function show(){var list=D.items.map(function(p){return{p:p,s:score(p)}}).filter(function(x){return x.s>-50}).sort(function(x,y){return y.s-x.s||x.p.price-y.p.price}).slice(0,3);
var h='<p class="as-eyebrow">Your scent matches</p><h3>We think you’ll love these</h3><div class="as-picks">';
list.forEach(function(x,i){var p=x.p;h+='<article class="as-pick'+(i?'':' is-top')+'">'+(i?'':'<span class="as-badge">Best match</span>')+(p.img?'<img src="'+e(p.img)+'" alt="">':'')+'<h4>'+e(p.name)+'</h4><p class="as-fam">'+e(p.label)+' · '+e(D.labels[p['for']])+'</p><p class="as-n">'+e(p.notes.join(' · '))+'</p><p class="as-price">'+e(p.priceHtml)+'</p><a class="as-btn" href="'+e(p.cart)+'">Add to cart</a><a class="as-link" href="'+e(p.url)+'">Details</a></article>'});
h+='</div>';if(!list.length)h+='<p>No exact match. Try a different budget or browse the full collection.</p>';
if(D.atom)h+='<div class="as-upsell">Add a <strong>'+e(D.atom.name)+'</strong> for your bag ('+e(D.atom.price)+'). <a href="'+e(D.atom.cart)+'">Add atomiser</a></div>';
h+='<button type="button" class="as-restart">Start again</button>';res.innerHTML=h;res.hidden=false;go(steps.length);bar.style.width='100%'}
w.addEventListener('click',function(ev){var o=ev.target.closest('.as-opt');if(o){var s=o.closest('.as-q');a[s.getAttribute('data-key')]=o.getAttribute('data-v');[].forEach.call(s.querySelectorAll('.as-opt'),function(b){b.classList.toggle('is-picked',b===o)});setTimeout(function(){at+1<steps.length?go(at+1):show()},220);return}
if(ev.target.closest('.as-back')){go(Math.max(0,at-1));return}if(ev.target.closest('.as-restart')){a={};res.hidden=true;[].forEach.call(w.querySelectorAll('.is-picked'),function(b){b.classList.remove('is-picked')});go(0)}});go(0)})();
JS;
	}

	public static function reviews() {
		self::assets();
		$q     = new WP_Query(
			array(
				'post_type'      => 'as_review',
				'post_status'    => 'publish',
				'posts_per_page' => 24,
				'no_found_rows'  => true,
			)
		);
		$sum   = 0;
		$n     = 0;
		$cards = '';
		foreach ( $q->posts as $r ) {
			$rt   = max( 1, min( 5, (int) get_post_meta( $r->ID, 'rating', true ) ) );
			$sum += $rt;
			++$n;
			$meta   = array_filter( array( get_post_meta( $r->ID, 'town', true ), get_post_meta( $r->ID, 'scent', true ) ) );
			$cards .= '<article class="as-rev"><div class="as-stars" aria-label="' . $rt . ' out of 5">' . str_repeat( '★', $rt ) . '<i>' . str_repeat( '★', 5 - $rt ) . '</i></div><p>' . esc_html( wp_strip_all_tags( $r->post_content ) ) . '</p><footer><strong>' . esc_html( $r->post_title ) . '</strong>' . ( $meta ? '<span>' . esc_html( implode( ' · ', $meta ) ) . '</span>' : '' ) . '</footer></article>';
		}
		$avg    = $n ? number_format( $sum / $n, 1 ) : '–';
		$notice = '';
		if ( isset( $_GET['as_thanks'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
			$notice = '<p class="as-ok">Thank you! Your review has been sent and will appear once approved.</p>';
		}
		if ( isset( $_GET['as_err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
			$notice = '<p class="as-errm">Please add your name, a rating and a short review.</p>';
		}
		$opts = '<option value="">Which scent? (optional)</option>';
		foreach ( array_keys( self::PROFILES ) as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$opts .= '<option>' . esc_html( $p->get_name() ) . '</option>';
			}
		}
		$stars = '';
		for ( $i = 5; $i >= 1; $i-- ) {
			$stars .= '<input type="radio" id="as-r' . $i . '" name="rating" value="' . $i . '"><label for="as-r' . $i . '" title="' . $i . ' stars">★</label>';
		}
		return '<div class="as-rev-sum"><b>' . esc_html( $avg ) . '</b><div><span class="as-stars">★★★★★</span><small>from ' . (int) $n . ' customer review' . ( $n === 1 ? '' : 's' ) . '</small></div><a class="as-btn" href="#write-review">Write a review</a></div>'
		. '<div class="as-rev-grid">' . $cards . '</div>'
		. '<form id="write-review" class="as-finder as-rev-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . $notice
		. '<h3>Share your experience</h3><input type="hidden" name="action" value="as_review">' . wp_nonce_field( 'as_review', 'as_nonce', true, false )
		. '<p style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="as_web" tabindex="-1" autocomplete="off"></p>'
		. '<div class="as-grid"><label>Your name<input type="text" name="name" required autocomplete="name"></label><label>Town / parish<input type="text" name="town"></label></div>'
		. '<label>Fragrance<select name="scent">' . $opts . '</select></label>'
		. '<fieldset class="as-rate"><legend>Your rating</legend><div class="as-starpick">' . $stars . '</div></fieldset>'
		. '<label>Your review<textarea name="message" rows="4" required></textarea></label>'
		. '<button type="submit" class="as-btn" style="border:0">Submit review</button></form>';
	}

	public static function handle_review() {
		$back = remove_query_arg( array( 'as_err', 'as_thanks' ), ( wp_get_referer() ? wp_get_referer() : home_url( '/' ) ) );
		if ( ! isset( $_POST['as_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['as_nonce'] ) ), 'as_review' ) || ! empty( $_POST['as_web'] ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$name   = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$rating = max( 0, min( 5, (int) ( $_POST['rating'] ?? 0 ) ) );
		$msg    = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
		if ( ! $name || ! $rating || ! $msg ) {
			wp_safe_redirect( add_query_arg( 'as_err', 1, $back ) . '#write-review' );
			exit;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'as_review',
				'post_status'  => 'pending',
				'post_title'   => $name,
				'post_content' => $msg,
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, 'rating', $rating );
			update_post_meta( $id, 'town', sanitize_text_field( wp_unslash( $_POST['town'] ?? '' ) ) );
			update_post_meta( $id, 'scent', sanitize_text_field( wp_unslash( $_POST['scent'] ?? '' ) ) );
			wp_mail( get_option( 'admin_email' ), 'New Aurelle review awaiting approval (' . $rating . '★)', "$name wrote:\n\n$msg\n\nApprove: " . admin_url( 'edit.php?post_type=as_review&post_status=pending' ) );
		}
		wp_safe_redirect( add_query_arg( 'as_thanks', 1, $back ) . '#write-review' );
		exit;
	}

	private static function css() {
		return <<<'CSS'
.as-finder{background:#fff;border-radius:26px;padding:clamp(20px,4vw,40px);box-shadow:0 20px 50px rgba(42,14,28,.12);border:1px solid rgba(42,14,28,.06);max-width:900px;margin:0 auto;position:relative}
.as-bar{height:6px;background:#F3E3EA;border-radius:6px;overflow:hidden;margin-bottom:14px}.as-bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#9D174D,#C9A15A);transition:width .35s}
.as-count{font-size:.85rem;color:#7A6870;margin:0 0 6px}
.as-q{display:none;border:0;margin:0;padding:0}.as-q.is-on{display:block;animation:asIn .35s ease}@keyframes asIn{from{opacity:0;transform:translateX(12px)}}
.as-q legend,.as-finder h3{font-family:"Playfair Display",Georgia,serif;font-size:clamp(1.4rem,3vw,1.9rem);color:#2A0E1C;margin-bottom:18px;line-height:1.2;font-weight:500}
.as-opts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.as-opt{background:#FAF6F4!important;color:#2A0E1C!important;border:1.5px solid transparent!important;border-radius:16px!important;padding:16px 18px!important;text-align:left!important;font-weight:500!important;font-size:1rem!important;box-shadow:none!important;line-height:1.35!important;transition:all .15s!important}
.as-opt:hover{border-color:#9D174D!important;background:#FBEFF3!important;transform:none!important}.as-opt.is-picked{background:#9D174D!important;color:#fff!important}
.as-back,.as-restart{background:none!important;color:#9D174D!important;box-shadow:none!important;padding:10px 0!important;margin-top:10px;font-weight:600!important}
.as-eyebrow{text-transform:uppercase;letter-spacing:.1em;font-size:.75rem;font-weight:700;color:#9D174D;margin:0}
.as-picks{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.as-pick{position:relative;border:1px solid rgba(42,14,28,.08);border-radius:20px;padding:16px;text-align:center;display:flex;flex-direction:column}
.as-pick.is-top{border:2px solid #C9A15A;box-shadow:0 14px 34px rgba(157,23,77,.14)}
.as-badge{position:absolute;top:-12px;left:50%;transform:translateX(-50%);background:#C9A15A;color:#2A0E1C;font-size:.72rem;font-weight:700;padding:4px 12px;border-radius:999px;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap}
.as-pick img{width:100%;aspect-ratio:1;object-fit:contain;border-radius:14px;background:#FAF6F4;margin-bottom:10px}
.as-pick h4{font-size:1rem;margin:0 0 4px;color:#2A0E1C;font-family:Inter,sans-serif;font-weight:600}
.as-fam{display:block;font-size:.78rem;color:#9D174D;font-weight:600;letter-spacing:.02em;margin:2px 0 6px}
.as-n{font-size:.82rem;color:#6B5A62;margin:0 0 8px}.as-price{font-weight:700;color:#2A0E1C;margin:auto 0 10px}
.as-btn{display:inline-block;background:#9D174D;color:#fff!important;padding:.7em 1.4em;border-radius:999px;text-decoration:none;font-weight:600;box-shadow:0 10px 22px rgba(157,23,77,.28)}.as-btn:hover{background:#7A1039}
.as-link{display:block;margin-top:8px;color:#9D174D;font-weight:600;font-size:.9rem}
.as-upsell{margin-top:18px;background:#FBEFF3;border-radius:14px;padding:14px 18px}
.as-notes{margin:18px 0;border:1px solid rgba(42,14,28,.1);border-radius:18px;padding:16px 20px;background:#FFFBF9}
.as-notes-head{display:flex;justify-content:space-between;gap:10px;font-weight:700;color:#9D174D;font-size:.85rem;text-transform:uppercase;letter-spacing:.06em}
.as-notes ol{list-style:none;margin:12px 0;padding:0;display:grid;gap:8px}.as-notes li{display:grid;grid-template-columns:64px 1fr;gap:10px;align-items:baseline;color:#2A0E1C}
.as-notes li b{font-size:.75rem;text-transform:uppercase;letter-spacing:.08em;color:#C9A15A}.as-notes p{margin:0;font-size:.9rem;color:#6B5A62}
.as-rev-sum{display:flex;align-items:center;gap:18px;flex-wrap:wrap;background:#fff;border-radius:22px;padding:22px 26px;box-shadow:0 12px 30px rgba(42,14,28,.08);margin-bottom:24px}
.as-rev-sum b{font-family:"Playfair Display",Georgia,serif;font-size:3rem;line-height:1;color:#2A0E1C}.as-rev-sum small{display:block;color:#6B5A62}.as-rev-sum .as-btn{margin-left:auto}
.as-stars{color:#C9A15A;letter-spacing:2px}.as-stars i{font-style:normal;color:#E7DCE0}
.as-rev-grid{columns:3 260px;column-gap:18px;margin-bottom:34px}
.as-rev{break-inside:avoid;background:#fff;border-radius:20px;padding:22px;margin-bottom:18px;box-shadow:0 10px 26px rgba(42,14,28,.07);border:1px solid rgba(42,14,28,.05)}
.as-rev p{margin:10px 0 14px;color:#2A0E1C}.as-rev footer strong{display:block;color:#2A0E1C}.as-rev footer span{font-size:.85rem;color:#6B5A62}
.as-rev-form label{display:block;font-weight:600;font-size:.92rem;margin-bottom:14px;color:#2A0E1C}.as-rev-form input:not([type=radio]),.as-rev-form select,.as-rev-form textarea{width:100%;margin-top:6px}
.as-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.as-rate{border:0;padding:0;margin:0 0 14px}.as-rate legend{font-weight:600;font-size:.92rem;color:#2A0E1C}
.as-starpick{display:inline-flex;flex-direction:row-reverse;gap:4px}.as-starpick input{position:absolute;opacity:0}.as-starpick label{font-size:2rem;color:#E7DCE0;cursor:pointer;margin:0}
.as-starpick input:checked~label,.as-starpick label:hover,.as-starpick label:hover~label{color:#C9A15A}.as-starpick input:focus-visible+label{outline:2px solid #9D174D;border-radius:4px}
.as-ok{background:#EEF8F1;color:#1E6B3A;border-radius:12px;padding:12px 16px}.as-errm{background:#FDECEA;color:#B3261E;border-radius:12px;padding:12px 16px}
@media(max-width:760px){.as-opts,.as-grid{grid-template-columns:1fr}.as-picks{grid-template-columns:1fr}.as-rev-sum .as-btn{margin-left:0}}
CSS;
	}
}
Aurelle_Atelier::init();
