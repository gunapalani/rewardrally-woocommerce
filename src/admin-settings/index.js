/**
 * Admin Settings Configuration
 * Provides admin dashboard configuration interface
 */

import './index.scss';

console.log('✅ Rewardrally Admin Settings Extension Loaded');

// Admin setup code
document.addEventListener('DOMContentLoaded', () => {
	const adminbar = document.querySelector('#adminmenu');
	if (adminbar) {
		console.log('✅ Admin interface detected');
	}
});
