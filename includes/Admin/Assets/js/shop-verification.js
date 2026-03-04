/**
 * Shop Verification Logic
 */

function initializeShopVerification() {
    console.log('🔍 Initializing shop verification...');

    const shopVerificationContainer = document.getElementById('shop-verification-container');
    const settingsForm = document.getElementById('rewardrally-settings-form');
    const shopId = window.rewardallyShopId;

    console.log('📋 Shop ID:', shopId);
    console.log('🔗 Verification Container:', shopVerificationContainer);
    console.log('📝 Settings Form:', settingsForm);

    // Check if container exists
    if (!shopVerificationContainer) {
        console.error('❌ Shop verification container not found!');
        return;
    }

    // Check if shop ID exists
    if (!shopId) {
        console.error('❌ Shop ID is not defined!');
        showShopError('Error: Shop ID could not be generated.', 'UNKNOWN');
        return;
    }

    console.log('🚀 Verifying shop with API...');
    verifyShopWithAPI(shopId);
}

function verifyShopWithAPI(shopId) {
    console.log('🔍 Calling API to verify if shop is configured:', shopId);

    const shopVerificationContainer = document.getElementById('shop-verification-container');
    const settingsForm = document.getElementById('rewardrally-settings-form');
    const apiUrl = `https://stage-gamificationapi.rewardrally.in/v1/tokens/ecommerce/appSpecific`;
    const payload = {
        appSpecificId: shopId,
    };

    console.log('📤 API Request to:', apiUrl);
    console.log('📨 Payload:', payload);

    fetch(apiUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    })
        .then(response => {
            console.log('📥 API Response Status:', response.status);

            if (!response.ok) {
                throw new Error(`Shop not configured. Status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('✅ API Response Data:', data);

            // Successfully verified - shop IS configured
            if (data && data.data) {
                console.log('✅ Shop is configured! Displaying settings form...');

                // Store token in localStorage for subsequent API calls
                if (data.data.token && data.data.token.access_token) {
                    const token = data.data.token.access_token;
                    localStorage.setItem('rewardrally_access_token', token);
                    console.log('💾 Access token stored in localStorage');
                }

                // Save app data if needed
                if (data.data.applicationId) {
                    // Store applicationId in window for use in save payload
                    window.rewardallyApplicationId = data.data.applicationId;
                    saveApplicationData(data.data);
                    console.log('📌 Application ID:', data.data.applicationId);

                    // Fetch game actions using the token
                    fetchGameActions(data.data.applicationId);
                }

                // Hide verification container and show settings form
                shopVerificationContainer.innerHTML = '';
                if (settingsForm) {
                    settingsForm.style.display = 'block';
                }

                // Fetch existing shop details to populate form (non-blocking)
                console.log('🔍 Fetching existing shop details to populate form...');
                if (typeof ShopDetailsService !== 'undefined') {
                    ShopDetailsService.fetchShopDetails(shopId)
                        .then(shopDetails => {
                            if (shopDetails) {
                                console.log('✅ Existing shop details found, storing for form...');
                                window.rewardallyShopDetails = shopDetails;
                                // Populate form fields with fetched data
                                ShopDetailsService.populateFormWithShopDetails(shopDetails);
                                console.log('📦 Shop details available:', shopDetails);
                            } else {
                                console.log('ℹ️ No existing shop details found - form ready for new entry');
                                window.rewardallyShopDetails = null;
                            }
                        })
                        .catch(err => {
                            console.warn('⚠️ Could not fetch shop details, form ready for manual entry:', err);
                            window.rewardallyShopDetails = null;
                        });
                } else {
                    console.warn('⚠️ ShopDetailsService not available');
                }
            } else {
                throw new Error('No app data in API response');
            }
        })
        .catch(error => {
            console.error('❌ Shop verification failed:', error);
            // Shop is NOT configured - show error card
            showShopError('Shop is not configured. Please copy your Shop ID, configure it in RewardRally Dashboard, then refresh this page.', shopId);
        });
}

function showShopError(message, shopId) {
    const shopVerificationContainer = document.getElementById('shop-verification-container');
    const settingsForm = document.getElementById('rewardrally-settings-form');

    let html = `
        <div class="shop-error-card">
            <h3>⚙️ Configuration Required</h3>
            <p>${message}</p>
    `;

    if (shopId) {
        html += `
            <p style="margin-top: 30px; font-weight: 600; font-size: 15px;">📌 Your Shop ID:</p>
            <div class="shop-id-display">
                <div class="shop-id-value">${escapeHtml(shopId)}</div>
                <button type="button" class="shop-id-copy-btn" onclick="copyShopId('${escapeHtml(shopId)}', this)">📋 Copy Shop ID</button>
            </div>
            <div style="background: #f0f7ff; border-left: 4px solid #0073aa; padding: 15px; margin-top: 20px; border-radius: 3px;">
                <p style="margin: 0; color: #0073aa; font-size: 13px; line-height: 1.6;">
                    <strong>Steps:</strong><br>
                    1️⃣ Copy your Shop ID above<br>
                    2️⃣ Log in to your RewardRally account<br>
                    3️⃣ Configure this Shop ID in the Dashboard<br>
                    4️⃣ Refresh this page to proceed
                </p>
            </div>
        `;
    }

    html += `</div>`;

    shopVerificationContainer.innerHTML = html;
    settingsForm.style.display = 'none';
}

function copyShopId(shopId, button) {
    navigator.clipboard.writeText(shopId).then(() => {
        const originalText = button.textContent;
        button.textContent = '✓ Copied to Clipboard!';
        button.classList.add('copied');

        setTimeout(() => {
            button.textContent = originalText;
            button.classList.remove('copied');
        }, 2500);
    }).catch(err => {
        console.error('Failed to copy:', err);
        alert('Failed to copy Shop ID. Please copy manually: ' + shopId);
    });
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function clearShopConfig() {
    console.log('🗑️ Clearing shop configuration...');
    if (confirm('⚠️ This will clear the stored shop configuration and force re-verification via API.\n\nContinue?')) {
        // Make AJAX call to clear the config
        fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=rewardrally_clear_shop_config&nonce=' + document.querySelector('[name="rewardrally_nonce"]')?.value || '',
        })
            .then(response => response.json())
            .then(data => {
                console.log('✅ Config cleared:', data);
                // Reload page to re-verify
                location.reload();
            })
            .catch(err => {
                console.error('❌ Error clearing config:', err);
                // Force reload anyway
                location.reload();
            });
    }
}

function saveApplicationData(appData) {
    console.log('💾 Saving application data:', appData);

    // Save app data to WordPress options via AJAX
    const formData = new FormData();
    formData.append('action', 'rewardrally_save_app_data');
    formData.append('app_data', JSON.stringify(appData));
    formData.append('nonce', document.querySelector('[name="rewardrally_nonce"]')?.value || '');

    fetch(ajaxurl, {
        method: 'POST',
        body: formData,
    })
        .then(response => response.json())
        .then(data => {
            console.log('✅ Application data saved:', data);
        })
        .catch(err => {
            console.error('⚠️ Error saving app data (non-blocking):', err);
        });
}

function saveStoreData(storeData) {
    console.log('💾 Saving store data:', storeData);

    // Save store data to WordPress options via AJAX
    const formData = new FormData();
    formData.append('action', 'rewardrally_save_store_data');
    formData.append('store_data', JSON.stringify(storeData));
    formData.append('nonce', document.querySelector('[name="rewardrally_nonce"]')?.value || '');

    console.log('📤 AJAX Request to:', ajaxurl);
    console.log('📨 AJAX Payload:', {
        action: 'rewardrally_save_store_data',
        store_data: storeData
    });

    fetch(ajaxurl, {
        method: 'POST',
        body: formData,
    })
        .then(response => {
            console.log('📥 AJAX Response Status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('✅ AJAX Response:', data);
            if (data.success) {
                console.log('✅ Store data saved successfully');
            } else {
                console.error('❌ Save failed:', data);
            }
        })
        .catch(err => {
            console.error('❌ AJAX Error:', err);
        });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function () {
    console.log('🎯 DOMContentLoaded event fired');
    console.log('📌 window.rewardallyShopId:', window.rewardallyShopId);
    console.log('⚙️ window.rewardallyStoreConfig:', window.rewardallyStoreConfig);

    // Small delay to ensure all elements are ready
    setTimeout(() => {
        initializeShopVerification();
    }, 100);
});
