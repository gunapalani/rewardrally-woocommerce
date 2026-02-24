/**
 * Storefront Extension - Rewards Display
 * Displays rewards widget to customers on the storefront
 */

import './index.scss';

console.log('✅ Rewardrally Storefront Extension Loading...');

/**
 * Initialize Rewards Widget
 */
function initRewardsWidget() {
    console.log('🎯 Initializing Rewards Widget...');

    const rewardsWidget = document.createElement('div');
    rewardsWidget.className = 'rewardrally-rewards-widget';
    rewardsWidget.innerHTML = `
		<div class="rewardrally-rewards-container">
			<div class="rewards-icon">🎁</div>
			<div class="rewards-content">
				<h3>Earn Rewards Points</h3>
				<p>Join our rewards program and earn points on every purchase!</p>
				<div class="rewards-features">
					<div class="feature">
						<span class="feature-icon">⭐</span>
						<span class="feature-text">1 Point = 100 Purchase</span>
					</div>
					<div class="feature">
						<span class="feature-icon">🏆</span>
						<span class="feature-text">Redeem for Discounts</span>
					</div>
					<div class="feature">
						<span class="feature-icon">🎉</span>
						<span class="feature-text">Exclusive Rewards</span>
					</div>
				</div>
				<button class="rewards-btn">Learn More</button>
			</div>
		</div>
	`;

    const insertionPoints = [
        document.querySelector('.site-content'),
        document.querySelector('main'),
        document.querySelector('.content'),
        document.querySelector('article'),
        document.querySelector('.post'),
    ];

    let inserted = false;

    for (const point of insertionPoints) {
        if (point) {
            point.parentElement.insertBefore(rewardsWidget, point);
            console.log('✅ Rewards Widget inserted at:', point.className);
            inserted = true;
            break;
        }
    }

    if (!inserted) {
        const firstElement = document.body.firstElementChild;
        if (firstElement) {
            document.body.insertBefore(rewardsWidget, firstElement);
        } else {
            document.body.appendChild(rewardsWidget);
        }
        console.log('✅ Rewards Widget inserted at top of body');
        inserted = true;
    }

    if (inserted) {
        const rewardsBtn = document.querySelector('.rewards-btn');
        if (rewardsBtn) {
            rewardsBtn.addEventListener('click', () => {
                alert('Welcome to Rewardrally Rewards Program!');
            });
            console.log('✅ Click handler attached');
        }
    }

    return inserted;
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    console.log('⏳ Waiting for DOM...');
    document.addEventListener('DOMContentLoaded', initRewardsWidget);
} else {
    console.log('▶️ DOM already loaded, initializing...');
    initRewardsWidget();
}

// Export for global access
if (typeof window !== 'undefined') {
    window.rewardallyStorefront = {
        version: '1.0.0',
        loaded: true,
    };
    console.log('✅ Rewardrally Storefront Extension Ready');
}
