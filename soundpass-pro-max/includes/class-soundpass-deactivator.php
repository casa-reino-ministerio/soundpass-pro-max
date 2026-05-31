<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_Deactivator {
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
