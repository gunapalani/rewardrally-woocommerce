/**
 * Shop Details API Service - Frontend implementation for shop synchronization
 * Mirrors the TypeScript ShopDetailsService functionality
 * Makes DIRECT API calls like game-actions.js (not through WordPress AJAX)
 */

const ShopDetailsService = {
    API_BASE_URL: 'https://stage-gamificationapi.rewardrally.in/',

    /**
     * Show toast notification
     * @param {string} message - Toast message
     * @param {string} type - 'success', 'error', 'warning', 'info'
     * @param {number} duration - Duration in ms (default 3000)
     */
    showToast(message, type = 'info', duration = 3000) {
        const toastBox = document.getElementById('rewardrally-toast-container') || this.createToastContainer();
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <span class="toast-message">${message}</span>
            </div>
        `;
        
        toastBox.appendChild(toast);
        
        setTimeout(() => {
            toast.classList.add('toast-show');
        }, 10);
        
        setTimeout(() => {
            toast.classList.remove('toast-show');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },

    /**
     * Create toast container if it doesn't exist
     */
    createToastContainer() {
        const container = document.createElement('div');
        container.id = 'rewardrally-toast-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        `;
        document.body.appendChild(container);
        
        // Add toast styles
        if (!document.getElementById('rewardrally-toast-styles')) {
            const style = document.createElement('style');
            style.id = 'rewardrally-toast-styles';
            style.innerHTML = `
                .toast {
                    padding: 15px 20px;
                    border-radius: 4px;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
                    font-size: 14px;
                    min-width: 300px;
                    opacity: 0;
                    transition: opacity 0.3s ease;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }
                .toast-show {
                    opacity: 1;
                }
                .toast-success {
                    background-color: #4CAF50;
                    color: white;
                }
                .toast-error {
                    background-color: #f44336;
                    color: white;
                }
                .toast-warning {
                    background-color: #ff9800;
                    color: white;
                }
                .toast-info {
                    background-color: #2196F3;
                    color: white;
                }
                .toast-content {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }
                .toast-message {
                    flex: 1;
                }
            `;
            document.head.appendChild(style);
        }
        
        return container;
    },
     /* Fetch shop details directly from API
     * @param {string} shopId - The shop ID to fetch
     * @returns {Promise<Object|null>} - Shop details or null if not found
     */
    async fetchShopDetails(shopId) {
        try {
            console.log('🔍 Fetching shop details for shopId:', shopId);

            // Get token from localStorage
            const rrToken = localStorage.getItem('rewardrally_access_token');

            if (!rrToken) {
                console.warn('⚠️ No access token found - cannot fetch shop details');
                return null;
            }

            const apiUrl = `${this.API_BASE_URL}v1/shopify/shopId/${encodeURIComponent(shopId)}`;

            console.log('📤 API Request to:', apiUrl);
            console.log('🔐 Using Bearer token');

            const response = await fetch(apiUrl, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${rrToken}`,
                },
            });

            console.log('📬 Response Status:', response.status);

            if (!response.ok) {
                console.warn(`⚠️ API returned status ${response.status}`);
            }

            const result = await response.json();
            console.log('📦 API Response:', result);

            if (result.data) {
                console.log('✅ Shop details found:', result.data);
                return result.data;
            } else {
                console.warn('⚠️ No shop data in response:', result.message || 'Unknown error');
                return null;
            }
        } catch (error) {
            console.warn('⚠️ Error fetching shop details:', error);
            return null;
        }
    },

    /**
     * Save or update shop details directly to API
     * @param {string} shopId - The shop ID
     * @param {Object} credentials - Credentials/data to save
     * @param {Object|null} existingShop - Existing shop data (if updating)
     * @returns {Promise<Object|null>} - Saved shop data or null on failure
     */
    async saveShopDetails(shopId, credentials, existingShop = null) {
        try {
            console.log('💾 Saving shop details for shopId:', shopId);
            console.log('📨 Credentials:', credentials);

            // Get token from localStorage
            const rrToken = localStorage.getItem('rewardrally_access_token');

            if (!rrToken) {
                console.warn('⚠️ No access token found - cannot save shop details');
                return null;
            }

            // Get existing shop details if not provided
            const shopDetails = existingShop || (await this.fetchShopDetails(shopId));

            // Build payload
            let payload = {};

            if (shopDetails) {
                // Merge existing shop data with new credentials
                payload = { ...shopDetails, ...credentials };
                console.log('🔄 Merging with existing shop data');
            } else {
                // New shop
                payload = credentials;
                console.log('✨ Creating new shop');
            }

            // Preserve shop field if it exists
            if (shopDetails?.shop && !payload.shop) {
                payload.shop = shopDetails.shop;
                console.log('📌 Preserved shop field:', shopDetails.shop);
            }

            // Determine if POST (new) or PUT (update)
            const isUpdate = shopDetails?._id ? true : false;
            const method = isUpdate ? 'PUT' : 'POST';
            const apiUrl = isUpdate
                ? `${this.API_BASE_URL}v1/shopify/${shopDetails._id}`
                : `${this.API_BASE_URL}v1/shopify`;

            console.log(`📤 ${method} Request to:`, apiUrl);
            console.log('🔐 Using Bearer token');
            console.log('📋 Payload:', payload);

            const response = await fetch(apiUrl, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${rrToken}`,
                },
                body: JSON.stringify(payload),
            });

            console.log('📬 Response Status:', response.status);

            const result = await response.json();
            console.log('📦 Response:', result);

            if (response.ok && result.data) {
                console.log('✅ Shop details saved successfully');
                this.showToast('✅ Shop details saved successfully!', 'success');
                return result.data;
            } else {
                console.error('❌ Save failed:', result.message || 'Unknown error');
                this.showToast('❌ Failed to save shop details: ' + (result.message || 'Unknown error'), 'error');
                return null;
            }
        } catch (error) {
            console.error('❌ Error saving shop details:', error);
            this.showToast('❌ Error saving shop details: ' + error.message, 'error');
            return null;
        }
    },

    /**
     * Sync shop details to API (full sync operation)
     * Builds payload from current WordPress settings and syncs to API
     */
    async syncShopToApi() {
        try {
            console.log('🔄 Syncing shop details to API...');

            // Get token from localStorage
            const rrToken = localStorage.getItem('rewardrally_access_token');

            if (!rrToken) {
                console.warn('⚠️ No access token found - cannot sync shop details');
                return null;
            }

            // Build payload from current form values
            const payload = this.buildShopPayload();

            console.log('📋 Payload to sync:', payload);

            // Get shop ID from global
            const shopId = window.rewardallyShopId;
            if (!shopId) {
                console.error('❌ Shop ID not found');
                return null;
            }

            // First fetch existing shop
            const existingShop = await this.fetchShopDetails(shopId);

            // Merge with existing if present
            let dataToSync = payload;
            if (existingShop) {
                dataToSync = { ...existingShop, ...payload };
                console.log('🔄 Merged with existing shop data');
            }

            // Determine if POST (new) or PUT (update)
            const isUpdate = existingShop?._id ? true : false;
            const method = isUpdate ? 'PUT' : 'POST';
            const apiUrl = isUpdate
                ? `${this.API_BASE_URL}v1/shopify/${existingShop._id}`
                : `${this.API_BASE_URL}v1/shopify`;

            console.log(`📤 ${method} Request to:`, apiUrl);
            console.log('🔐 Using Bearer token');

            const response = await fetch(apiUrl, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${rrToken}`,
                },
                body: JSON.stringify(dataToSync),
            });

            console.log('📬 Response Status:', response.status);

            const result = await response.json();

            console.log('📦 Response:', result);

            if (response.ok && result.data) {
                console.log('✅ Shop sync successful');
                this.showToast('✅ Shop synced successfully!', 'success');
                return result.data;
            } else {
                console.error('❌ Sync failed:', result.message || 'Unknown error');
                this.showToast('❌ Sync failed: ' + (result.message || 'Unknown error'), 'error');
                return null;
            }
        } catch (error) {
            console.error('❌ Error syncing shop details:', error);
            this.showToast('❌ Error syncing shop: ' + error.message, 'error');
            return null;
        }
    },

    /**
     * Build shop payload from current form values
     * @returns {Object} - Shop payload ready for API
     */
    buildShopPayload() {
        // Parse discount rules
        const discountRulesJson = document.getElementById('rewardrally_discount_rules')?.value || '[]';
        let discountRules = [];
        try {
            discountRules = JSON.parse(discountRulesJson);
        } catch (e) {
            console.warn('❌ Failed to parse discount rules:', e);
            discountRules = [];
        }

        // Parse reward rules
        const rewardRulesJson = document.getElementById('rewardrally_reward_rules')?.value || '[]';
        let rewardRules = [];
        try {
            rewardRules = JSON.parse(rewardRulesJson);
        } catch (e) {
            console.warn('❌ Failed to parse reward rules:', e);
            rewardRules = [];
        }

        const payload = {
            shopId: window.rewardallyShopId || '',
            shop: document.getElementById('rewardrally_shop_name')?.value || 'woocommerce-store',
            applicationId: document.getElementById('rewardrally_application_id')?.value || window.rewardallyApplicationId || '',
            pointCoversion: parseInt(document.getElementById('rewardrally_point_conversion')?.value) || 1,
            position: document.getElementById('rewardrally_widget_position')?.value || 'bottom-right',
            themeColor: document.getElementById('rewardrally_theme_color')?.value || '#FF0000',
            rewardName: document.getElementById('rewardrally_reward_name')?.value || 'Points',
            rewardTrigger: document.getElementById('rewardrally_reward_trigger')?.value || 'orderCreate',
            showLoginNudge: document.getElementById('rewardrally_show_login_nudge')?.checked || false,
            offsetX: document.getElementById('rewardrally_offset_x')?.value || '20',
            desktopOffsetY: document.getElementById('rewardrally_desktop_offset_y')?.value || '20',
            mobileOffsetY: document.getElementById('rewardrally_mobile_offset_y')?.value || '0',
            allowedPaths: document.getElementById('rewardrally_allowed_paths')?.value || '/',
            discountRules: discountRules,
            rewardRules: rewardRules,
            gameActions: {
                order: document.getElementById('rewardrally_game_action_1')?.value || '',
                welcome: document.getElementById('rewardrally_game_action_2')?.value || '',
            },
        };

        console.log('📋 Built shop payload:', payload);
        return payload;
    },

    /**
     * Get shop details from API and display them
     * @returns {Promise<void>}
     */
    async displayShopDetails() {
        try {
            console.log('🔍 Displaying shop details...');

            // Assuming you have a way to get the shop ID
            const shopIdElement = document.getElementById('rewardrally_shop_id');
            if (!shopIdElement) {
                console.warn('Shop ID element not found');
                return;
            }

            const shopId = shopIdElement.value || shopIdElement.textContent;
            const shopDetails = await this.fetchShopDetails(shopId);

            if (shopDetails) {
                // Display the details in a card or modal
                document.getElementById('shop-details-container').innerHTML = `
          <div class="shop-details-card">
            <h3>Shop Details</h3>
            <p><strong>Shop:</strong> ${this.escapeHtml(shopDetails.shop)}</p>
            <p><strong>Shop ID:</strong> ${this.escapeHtml(shopDetails.shopId)}</p>
            <p><strong>Application ID:</strong> ${this.escapeHtml(shopDetails.applicationId)}</p>
            <p><strong>Theme Color:</strong> <span style="color: ${this.escapeHtml(shopDetails.themeColor)}">${this.escapeHtml(shopDetails.themeColor)}</span></p>
            <p><strong>Converted Points:</strong> ${shopDetails.pointCoversion}</p>
            <p><strong>Reward Name:</strong> ${this.escapeHtml(shopDetails.rewardName)}</p>
          </div>
        `;
      } else {
        console.log('No existing shop details found');
        document.getElementById('shop-details-container').innerHTML =
          '<p>No shop details found. Create a new one.</p>';
      }
    } catch (error) {
      console.error('Error displaying shop details:', error);
    }
  },

  /**
   * Populate form fields with shop details from API
   * @param {Object} shopDetails - Shop details from API
   */
  populateFormWithShopDetails(shopDetails) {
    if (!shopDetails) {
      console.warn('⚠️ No shop details to populate');
      return;
    }

    console.log('📝 Populating form with shop details...');

    // Set basic fields
    this.setFormValue('rewardrally_shop_name', shopDetails.shop);
    this.setFormValue('rewardrally_application_id', shopDetails.applicationId);
    this.setFormValue('rewardrally_point_conversion', shopDetails.pointCoversion);
    this.setFormValue('rewardrally_theme_color', shopDetails.themeColor);
    this.setFormValue('rewardrally_reward_name', shopDetails.rewardName);
    this.setFormValue('rewardrally_reward_trigger', shopDetails.rewardTrigger);
    this.setFormValue('rewardrally_widget_position', shopDetails.position);
    this.setFormValue('rewardrally_offset_x', shopDetails.offsetX);
    this.setFormValue('rewardrally_desktop_offset_y', shopDetails.desktopOffsetY);
    this.setFormValue('rewardrally_mobile_offset_y', shopDetails.mobileOffsetY);
    this.setFormValue('rewardrally_allowed_paths', shopDetails.allowedPaths);

    // Set checkbox
    const loginNudgeCheckbox = document.getElementById('rewardrally_show_login_nudge');
    if (loginNudgeCheckbox) {
      loginNudgeCheckbox.checked = shopDetails.showLoginNudge || false;
    }

    // Set game actions
    if (shopDetails.gameActions) {
      this.setFormValue('rewardrally_game_action_1', shopDetails.gameActions.order);
      this.setFormValue('rewardrally_game_action_2', shopDetails.gameActions.welcome);
    }

    // Set discount rules
    if (shopDetails.discountRules && Array.isArray(shopDetails.discountRules)) {
      this.populateDiscountRules(shopDetails.discountRules);
      console.log('✅ Discount rules populated');
    }

    // Set reward rules
    if (shopDetails.rewardRules && Array.isArray(shopDetails.rewardRules)) {
      this.populateRewardRules(shopDetails.rewardRules);
      console.log('✅ Reward rules populated');
    }

    console.log('✅ Form populated with shop details');
  },

  /**
   * Populate discount rules by creating DOM elements
   * @param {Array} discountRules - Array of discount rule objects
   */
  populateDiscountRules(discountRules) {
    const container = document.getElementById('discount-rules-container');
    if (!container) {
      console.warn('❌ Discount rules container not found');
      return;
    }

    // Clear existing rules
    container.innerHTML = '';

    // Add each rule
    discountRules.forEach((rule, index) => {
      const html = `
        <div class="discount-rule" data-index="${index}">
            <h4>Discount Rule ${index + 1}</h4>
            <div class="rule-row">
                <div class="form-group">
                    <label>Coins Required</label>
                    <input type="number" class="discount-coins" placeholder="100" min="0" value="${rule.coins || 0}">
                </div>
                <div class="form-group">
                    <label>Min Cart Value</label>
                    <input type="number" class="discount-min-cart" placeholder="500" min="0" step="0.01" value="${rule.minCartValue || 0}">
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Discount Amount/Percent</label>
                    <input type="number" class="discount-value" placeholder="10" min="0" step="0.01" value="${rule.discount || 0}">
                </div>
                <div class="form-group">
                    <label>Discount Type</label>
                    <select class="discount-type">
                        <option value="Amount" ${rule.discountType === 'Amount' ? 'selected' : ''}>Amount (₹)</option>
                        <option value="Percent" ${rule.discountType === 'Percent' ? 'selected' : ''}>Percent (%)</option>
                    </select>
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Rule Name</label>
                    <input type="text" class="discount-name" placeholder="e.g., 10% off" value="${rule.ruleName || ''}">
                </div>
            </div>
            <div class="rule-row full">
                <div class="form-group">
                    <label>Description</label>
                    <textarea class="discount-desc" placeholder="Describe this discount rule" rows="2">${rule.description || ''}</textarea>
                </div>
            </div>
            <button type="button" class="remove-rule" onclick="removeRule(this)">Remove Rule</button>
        </div>
      `;
      container.insertAdjacentHTML('beforeend', html);
    });

    updateDiscountRulesJSON();
  },

  /**
   * Populate reward rules by creating DOM elements
   * @param {Array} rewardRules - Array of reward rule objects
   */
  populateRewardRules(rewardRules) {
    const container = document.getElementById('reward-rules-container');
    if (!container) {
      console.warn('❌ Reward rules container not found');
      return;
    }

    // Clear existing rules
    container.innerHTML = '';

    // Add each rule
    rewardRules.forEach((rule, index) => {
      const stepsDisplay = rule.type === 'redeem' ? 'block' : 'none';
      const stepsValue = Array.isArray(rule.steps) ? rule.steps.join('\n') : '';

      const html = `
        <div class="reward-rule" data-index="${index}">
            <h4>Reward Rule ${index + 1}</h4>
            <div class="rule-row">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" class="reward-title" placeholder="e.g., Buy Product" value="${rule.title || ''}">
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select class="reward-type" onchange="toggleRewardStepsField(this)">
                        <option value="earn" ${rule.type === 'earn' ? 'selected' : ''}>Earn</option>
                        <option value="redeem" ${rule.type === 'redeem' ? 'selected' : ''}>Redeem</option>
                    </select>
                </div>
            </div>
            <div class="rule-row full">
                <div class="form-group">
                    <label>Description</label>
                    <textarea class="reward-desc" placeholder="What users do to earn/redeem" rows="2">${rule.description || ''}</textarea>
                </div>
            </div>
            <div class="rule-row full reward-steps-field" style="display: ${stepsDisplay};">
                <div class="form-group">
                    <label>Steps (one per line)</label>
                    <textarea class="reward-steps" placeholder="Step 1\nStep 2\nStep 3" rows="3">${stepsValue}</textarea>
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Icon URL (optional)</label>
                    <input type="url" class="reward-icon" placeholder="https://..." value="${rule.icon || ''}">
                </div>
            </div>
            <button type="button" class="remove-rule" onclick="removeRule(this)">Remove Rule</button>
        </div>
      `;
      container.insertAdjacentHTML('beforeend', html);
    });

    updateRewardRulesJSON();
  },

  /**
   * Helper to set form field value
   * @param {string} fieldId - Form field ID
   * @param {*} value - Value to set
   */
  setFormValue(fieldId, value) {
    const field = document.getElementById(fieldId);
    if (field) {
      field.value = value || '';
      console.log(`  ✓ ${fieldId} = ${value}`);
    }
  },
};
