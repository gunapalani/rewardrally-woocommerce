
import './index.scss';
import './rr-service.js'; // Ensure RewardRallyService is loaded

console.log('✅ Rewardrally Storefront Extension Loading...');

/**
 * Setup Reward Rally Configuration
 * Configures window.appConfig with shop data for the external bundle
 */
function setupRewardRallyConfig(shopData) {
	const storeConfig = window.rewardallyStoreConfig || {};
	const currentUser = getCurrentUser();

	// Get user ID - either from logged-in user or anonymous
	// NOTE: shopId is ALWAYS the same, userId changes per customer
	const userId = currentUser?.id ? String(currentUser.id) : 'anonymous-' + Math.random().toString(36).substr(2, 9);

	// Set up window.appConfig for the external bundle based on shop configuration
	globalThis.appConfig = {
		userId: userId,  // Different for each customer
		applicationId: shopData?.applicationId || '66a8deea6072d64ae35cc20c',
		clientId: storeConfig.clientId || '',
		clientSecret: storeConfig.clientSecret || '',
		gameAction: shopData?.gameActions?.order || '66a8deea6072d66a825cc215',
		shopId: shopData?.shopId || window.rewardallyShopId || 'default-shop-id',
		primaryColor: shopData?.themeColor || '#873eff',
		rewardName: shopData?.rewardName || 'Rewards',
		showDefault: storeConfig.showDefault || false,
		floatingLogin: () => {}, // Empty function
		showLoginNudge: shopData?.showLoginNudge || false,
		pointCoversion: shopData?.pointCoversion || 10,
		position: shopData?.position || 'bottom-left',
		rewardTrigger: shopData?.rewardTrigger || 'orderCreate',
		offsetX: shopData?.offsetX || '20',
		desktopOffsetY: shopData?.desktopOffsetY || '0',
		mobileOffsetY: shopData?.mobileOffsetY || '0',
		allowedPaths: shopData?.allowedPaths || '/',
		discountRules: shopData?.discountRules || [],
		rewardRules: shopData?.rewardRules || [],
	};

	console.log('✅ Reward Rally Config Initialized:', window.appConfig);
	console.log('📌 Shop ID (Same for ALL users):', globalThis.appConfig.shopId);
	console.log('👤 User ID (Different per customer):', userId);
}

/**
 * Initialize Reward Rally
 * Fetches shop credentials and sets up configuration
 */
async function rrInitialization() {
	try {
		// Check if RewardRallyService is available
		if (!window.RewardRallyService) {
			console.error('❌ RewardRallyService not available. Make sure rr-service.js is loaded');
			setupRewardRallyConfig({});
			return;
		}

		// Get shop ID from multiple sources
		let shopId = window.rewardallyShopId || window.woocommerceShopId || window.rewardallyStore?.id || 'default-shop-id';
		console.log('🔍 Attempting to fetch shop credentials for shopId:', shopId);

		// Also make sure window.rewardallyShopId is set for consistency
		if (!window.rewardallyShopId && shopId !== 'default-shop-id') {
			window.rewardallyShopId = shopId;
		}

		const shopData = await window.RewardRallyService.fetchShopCredentials(shopId);

		if (!shopData) {
			console.warn('⚠️ Failed to fetch shop credentials from API, using defaults');
			setupRewardRallyConfig({});
			return;
		}

		console.log('✅ Shop credentials fetched successfully:', {
			applicationId: shopData.applicationId,
			shopId: shopData.shopId,
			hasToken: !!shopData.rrToken,
			hasGameActions: !!shopData.gameActions
		});

		// Store applicationId for use in admin panel
		if (shopData.applicationId) {
			window.rewardallyApplicationId = shopData.applicationId;
			console.log('✅ Stored applicationId:', window.rewardallyApplicationId);
		}

		// Store rrToken for API calls
		if (shopData.rrToken) {
			window.rewardallyToken = shopData.rrToken;
			console.log('✅ Stored rrToken for future API calls');
		}

		try {
			const currentUser = getCurrentUser();
			console.log('👤 Current user details:', currentUser);

			// Only create/update user if they are logged in (userId > 0)
			if (currentUser?.id && parseInt(currentUser.id) > 0) {
				// User is logged in - create or update user
				const userId = String(currentUser.id);
				console.log('🔄 Creating/Updating user with ID:', userId);

				const userPayload = {
					userId,
					userName: currentUser.name || '',
					email: currentUser.email || '',
					customAttributes: { Role: ['Customer'] },
					application: [shopData.applicationId],
					profileImageUrl: ''
				};

				console.log('📤 Sending user payload:', userPayload);

				const user = await window.RewardRallyService.createOrUpdateUser(
					shopData.rrToken,
					userId,
					shopData.applicationId,
					userPayload
				);

				console.log('✅ User API response:', user);

				// If user was just created, trigger welcome game action
				if (user?.message === 'created' && shopData?.gameActions?.welcome) {
					console.log('🎉 User created successfully, triggering welcome game action');

					const gameActionPayload = {
						gameActionId: shopData.gameActions.welcome,
						userId: user?.data?.userId,
						correspondingUserId: '',
						correspondingUserApplicationId: ''
					};

					console.log('📤 Sending game action payload:', gameActionPayload);

					const gameActionResult = await window.RewardRallyService.triggerGameAction(
						shopData.rrToken,
						gameActionPayload
					);

					console.log('✅ Game action result:', gameActionResult);
				} else {
					console.log('ℹ️ User not newly created or no welcome game action configured');
				}
			} else {
				console.log('ℹ️ User not logged in (userId is 0 or empty) - skipping user creation/update');
			}
		} catch (userError) {
			console.warn('⚠️ User creation/update failed, but continuing with config:', userError.message);
		}

		// Setup the reward rally configuration
		setupRewardRallyConfig(shopData);
	} catch (error) {
		console.error('❌ Error in Reward Rally initialization:', error.message, error);
		setupRewardRallyConfig({});
	}
}

/**
 * Load external bundle from Azure blob storage
 */
function loadRewardRallyBundle() {
	const bundleUrl = 'https://stagegamificationui.blob.core.windows.net/npm-shopify-package/bundle.js';

	// Check if already loaded
	if (document.querySelector('script[src="' + bundleUrl + '"]')) {
		console.log('✅ Bundle already loaded');
		return;
	}

	// Create and load script
	const script = document.createElement('script');
	script.src = bundleUrl;
	script.async = true;
	script.onload = () => {
		console.log('✅ Reward Rally Bundle Loaded Successfully');
		// Trigger any initialization if needed
		if (window.rewardRallyInit) {
			window.rewardRallyInit();
		}
	};
	script.onerror = () => {
		console.error('❌ Failed to load Reward Rally Bundle');
	};
	document.head.appendChild(script);
}

/**
 * Create floating icon container
 */
function createFloatingIconContainer() {
	// Check if container already exists
	if (document.getElementById('reward-rally-floating-icon')) {
		console.log('✅ Floating icon container already exists');
		return;
	}

	// Create container
	const container = document.createElement('div');
	container.id = 'reward-rally-floating-icon';
	container.style.position = 'fixed';
	container.style.bottom = '20px';
	container.style.right = '20px';
	container.style.zIndex = '999999';
	document.body.appendChild(container);

	console.log('✅ Floating icon container created');
}

function getCurrentUser() {
    if (window.rewardallyUser) {
        console.log('✅ Found user in window.rewardallyUser:', window.rewardallyUser);
        return window.rewardallyUser;
    }
    console.log('ℹ️ No user in window.rewardallyUser');
    return null;
}

function getStoreData() {
    if (window.rewardallyStore) {
        console.log('✅ Found store data in window.rewardallyStore', window.rewardallyStore);
        return window.rewardallyStore;
    }
    return null;
}

async function initRewardsWidget() {
    console.log('🎯 Initializing Rewards Widget...');
    
    // Debug: Show what data we have available
    console.log('📊 Available window data:');
    console.log('  - rewardallyUser:', window.rewardallyUser);
    console.log('  - rewardallyStore:', window.rewardallyStore);
    console.log('  - rewardallyShopId:', window.rewardallyShopId);
    console.log('  - RewardRallyService:', !!window.RewardRallyService);

    // First, ensure we have the required data
    if (!window.rewardallyShopId && !window.woocommerceShopId && !window.rewardallyStore?.id) {
        console.error('❌ No shop ID found in any location. Please check that WordPress scripts are properly configured.');
        console.error('   Set window.rewardallyShopId or window.rewardallyStore.id from your WordPress template');
        return;
    }

    const user = getCurrentUser();
    const store = getStoreData();

    console.log('📝 Initialization state:');
    console.log('  - Shop ID:', window.rewardallyShopId || window.rewardallyStore?.id);
    console.log('  - Has User:', !!user);
    console.log('  - Has RewardRallyService:', !!window.RewardRallyService);

    // Initialize Reward Rally service with shop credentials and user setup
    await rrInitialization();

    // Create floating icon container in DOM
    createFloatingIconContainer();

    // Load the Reward Rally bundle from Azure blob storage
    loadRewardRallyBundle();

    const rewardsWidget = document.createElement('div');
    rewardsWidget.className = 'rewardrally-rewards-widget';
    
    let userGreeting = '';
    if (user && user.id !== 0) {
        userGreeting = `<div class="user-greeting">👤 Hi ${user.name}! (User ID: ${user.id}) | Store: ${store?.name || store?.id || 'N/A'}</div>`;
    } else if (store && store.id) {
        userGreeting = `<div class="user-greeting">🏪 Store: ${store.name || 'Store #' + store.id}</div>`;
    }
    
    rewardsWidget.innerHTML = `
		<div class="rewardrally-rewards-container">
		${userGreeting}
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
    document.addEventListener('DOMContentLoaded', () => initRewardsWidget());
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
