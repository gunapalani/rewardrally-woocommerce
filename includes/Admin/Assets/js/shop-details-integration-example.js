/**
 * Shop Details Integration Example
 * Shows practical patterns for using ShopDetailsService
 * 
 * This file demonstrates common use cases and can be adapted to your specific needs
 */

// ============================================================================
// PATTERN 1: Initialize Shop on Page Load
// ============================================================================

function initializeShop() {
  console.log('🚀 Initializing shop...');

  // Make sure globals are available from Settings.php
  if (!window.rewardallyShopId) {
    console.error('❌ Shop ID not found in window');
    return;
  }

  // Fetch existing shop details
  ShopDetailsService.fetchShopDetails(window.rewardallyShopId)
    .then((shopDetails) => {
      if (shopDetails) {
        console.log('✅ Existing shop loaded:', shopDetails);
        populateFormWithShopDetails(shopDetails);
        enableAutoSync();
      } else {
        console.log('📝 New shop - form ready for creation');
        enableFormSubmitHandler();
      }
    })
    .catch((error) => {
      console.error('❌ Failed to load shop:', error);
      showError('Failed to load shop details');
    });
}

// ============================================================================
// PATTERN 2: Populate Form with Existing Data
// ============================================================================

function populateFormWithShopDetails(shopDetails) {
  console.log('📝 Populating form with shop details...');

  // Map API data to form fields
  const fieldMapping = {
    rewardrally_theme_color: shopDetails.themeColor,
    rewardrally_reward_name: shopDetails.rewardName,
    rewardrally_point_conversion: shopDetails.pointConversion,
    rewardrally_show_login_nudge: shopDetails.showLoginNudge,
    rewardrally_offset_x: shopDetails.offsetX,
    rewardrally_desktop_offset_y: shopDetails.desktopOffsetY,
    rewardrally_mobile_offset_y: shopDetails.mobileOffsetY,
    rewardrally_allowed_paths: shopDetails.allowedPaths,
  };

  // Set form values
  Object.entries(fieldMapping).forEach(([fieldId, value]) => {
    const element = document.getElementById(fieldId);
    if (element) {
      if (element.type === 'checkbox') {
        element.checked = !!value;
      } else if (element.type === 'color') {
        element.value = value || '#FF0000';
      } else {
        element.value = value || '';
      }
      console.log(`✅ Set ${fieldId} = ${value}`);
    }
  });

  // Restore game actions
  if (shopDetails.gameActions) {
    if (shopDetails.gameActions.primary) {
      document.getElementById('rewardrally_game_action_1').value = shopDetails.gameActions.primary;
    }
    if (shopDetails.gameActions.secondary) {
      document.getElementById('rewardrally_game_action_2').value = shopDetails.gameActions.secondary;
    }
  }
}

// ============================================================================
// PATTERN 3: Auto-Save on Form Changes (Debounced)
// ============================================================================

function enableAutoSync() {
  console.log('🔄 Enabling auto-sync on form changes...');

  const form = document.getElementById('rewardrally-settings-form');
  if (!form) {
    console.warn('⚠️ Settings form not found');
    return;
  }

  let syncTimeout = null;
  const syncDelay = 1500; // milliseconds

  form.addEventListener('change', (e) => {
    // Only sync form fields
    if (!e.target.name.startsWith('rewardrally_')) return;

    console.log(`📝 Field changed: ${e.target.name}`);

    // Clear previous timeout
    if (syncTimeout) clearTimeout(syncTimeout);

    // Show sync indicator
    showSyncIndicator('Syncing...');

    // Schedule sync
    syncTimeout = setTimeout(async () => {
      const payload = ShopDetailsService.buildShopPayload();

      try {
        const result = await ShopDetailsService.saveShopDetails(
          window.rewardallyShopId,
          payload
        );

        if (result) {
          console.log('✅ Shop synced successfully');
          showSyncIndicator('✅ Synced', 2000);
        } else {
          console.error('❌ Sync failed');
          showSyncIndicator('❌ Sync failed', 3000);
        }
      } catch (error) {
        console.error('❌ Sync error:', error);
        showSyncIndicator('❌ Error', 3000);
      }
    }, syncDelay);
  });
}

// ============================================================================
// PATTERN 4: Manual Sync Button Handler
// ============================================================================

function setupManualSyncButton() {
  console.log('🔘 Setting up manual sync button...');

  const syncButton = document.getElementById('rewardrally-sync-button');
  if (!syncButton) {
    console.warn('⚠️ Sync button not found');
    return;
  }

  syncButton.addEventListener('click', async (e) => {
    e.preventDefault();
    console.log('🔄 Manual sync triggered');

    syncButton.disabled = true;
    syncButton.textContent = 'Syncing...';

    try {
      // Use the dedicated sync endpoint
      const result = await ShopDetailsService.syncShopToApi();

      if (result) {
        console.log('✅ Shop synced successfully:', result);
        syncButton.textContent = '✅ Synced!';
        showSuccessNotification('All settings synced to API!');

        // Reset button after 2 seconds
        setTimeout(() => {
          syncButton.disabled = false;
          syncButton.textContent = 'Sync to API';
        }, 2000);
      } else {
        console.error('❌ Sync failed');
        syncButton.textContent = '❌ Failed';
        showErrorNotification('Failed to sync settings');

        setTimeout(() => {
          syncButton.disabled = false;
          syncButton.textContent = 'Sync to API';
        }, 2000);
      }
    } catch (error) {
      console.error('❌ Sync error:', error);
      syncButton.textContent = '❌ Error';
      showErrorNotification('Error syncing settings');

      setTimeout(() => {
        syncButton.disabled = false;
        syncButton.textContent = 'Sync to API';
      }, 2000);
    }
  });
}

// ============================================================================
// PATTERN 5: Form Submit - Save and Create Shop
// ============================================================================

function enableFormSubmitHandler() {
  console.log('📋 Enabling form submit handler...');

  const form = document.getElementById('rewardrally-settings-form');
  if (!form) {
    console.warn('⚠️ Settings form not found');
    return;
  }

  // Override form submission
  form.addEventListener('submit', async (e) => {
    // Allow WordPress settings submission but also sync
    const shopData = ShopDetailsService.buildShopPayload();

    try {
      const result = await ShopDetailsService.saveShopDetails(
        window.rewardallyShopId,
        shopData
      );

      if (result) {
        console.log('✅ Shop created/updated in API:', result);
        // Continue with WordPress settings save
        // (don't prevent default)
      } else {
        console.warn('⚠️ Failed to save to API, but continuing with WordPress save');
      }
    } catch (error) {
      console.error('❌ Error saving shop:', error);
      showErrorNotification('Warning: Could not sync to API');
    }
  });
}

// ============================================================================
// PATTERN 6: Display Shop Details Card
// ============================================================================

function displayShopInfoCard() {
  console.log('🎴 Creating shop info card...');

  ShopDetailsService.fetchShopDetails(window.rewardallyShopId)
    .then((shopDetails) => {
      if (!shopDetails) return;

      const html = `
        <div class="shop-info-card">
          <h4>Current Shop Configuration</h4>
          <table>
            <tr>
              <td><strong>Shop Name:</strong></td>
              <td>${escapeHtml(shopDetails.shop)}</td>
            </tr>
            <tr>
              <td><strong>Shop ID:</strong></td>
              <td><code>${escapeHtml(shopDetails.shopId)}</code></td>
            </tr>
            <tr>
              <td><strong>Application ID:</strong></td>
              <td><code>${escapeHtml(shopDetails.applicationId)}</code></td>
            </tr>
            <tr>
              <td><strong>Theme Color:</strong></td>
              <td>
                <span style="display: inline-block; width: 20px; height: 20px; 
                            background-color: ${escapeHtml(shopDetails.themeColor)}; 
                            border: 1px solid #ccc;"></span>
                ${escapeHtml(shopDetails.themeColor)}
              </td>
            </tr>
            <tr>
              <td><strong>Point Conversion:</strong></td>
              <td>${shopDetails.pointConversion}</td>
            </tr>
            <tr>
              <td><strong>Reward Name:</strong></td>
              <td>${escapeHtml(shopDetails.rewardName)}</td>
            </tr>
            <tr>
              <td><strong>Last Updated:</strong></td>
              <td>${new Date(shopDetails.updatedAt).toLocaleString()}</td>
            </tr>
          </table>
        </div>
      `;

      document.getElementById('shop-info-container').innerHTML = html;
    });
}

// ============================================================================
// PATTERN 7: Validate Form before Sending
// ============================================================================

function validateShopPayload(payload) {
  console.log('✔️ Validating shop payload...');

  const errors = [];

  // Validate required fields
  if (!payload.shop || payload.shop.trim() === '') {
    errors.push('Shop name is required');
  }

  if (!payload.accessToken) {
    errors.push('Access token is missing');
  }

  if (payload.pointConversion < 1) {
    errors.push('Point conversion must be at least 1');
  }

  // Validate email format if present
  if (payload.email && !isValidEmail(payload.email)) {
    errors.push('Invalid email format');
  }

  if (errors.length > 0) {
    console.error('❌ Validation errors:', errors);
    showErrorNotification('Validation errors:\n' + errors.join('\n'));
    return false;
  }

  console.log('✅ Payload validated successfully');
  return true;
}

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

function showSyncIndicator(message, duration = null) {
  const indicator = document.getElementById('sync-indicator');
  if (!indicator) return;

  indicator.textContent = message;
  indicator.style.display = 'block';

  if (duration) {
    setTimeout(() => {
      indicator.style.display = 'none';
    }, duration);
  }
}

function showSuccessNotification(message) {
  console.log('✅ ' + message);
  // Implement your notification UI here
  // e.g., showAlert(message, 'success', 3000);
}

function showErrorNotification(message) {
  console.error('❌ ' + message);
  // Implement your notification UI here
  // e.g., showAlert(message, 'error', 5000);
}

function showError(message) {
  console.error('❌ ' + message);
  // Implement your error UI here
}

function escapeHtml(text) {
  const map = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
  };
  return text.replace(/[&<>"']/g, (m) => map[m]);
}

function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// ============================================================================
// INITIALIZATION
// ============================================================================

document.addEventListener('DOMContentLoaded', () => {
  console.log('🎯 Shop Details Integration Ready');

  // Choose initialization pattern based on your needs:
  initializeShop();
  // setupManualSyncButton();
  // displayShopInfoCard();
});
