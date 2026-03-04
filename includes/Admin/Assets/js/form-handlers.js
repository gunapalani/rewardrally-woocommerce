/**
 * Form Handlers for Settings
 */

function togglePasswordVisibility(fieldId) {
    const field = document.getElementById(fieldId);
    const button = event.target;
    if (field.type === 'password') {
        field.type = 'text';
        button.textContent = 'Hide';
    } else {
        field.type = 'password';
        button.textContent = 'Show';
    }
}

// ============ DISCOUNT RULES ============

function addDiscountRule() {
    const container = document.getElementById('discount-rules-container');
    const index = container.children.length;
    const html = `
        <div class="discount-rule" data-index="${index}">
            <h4>Discount Rule ${index + 1}</h4>
            <div class="rule-row">
                <div class="form-group">
                    <label>Coins Required</label>
                    <input type="number" class="discount-coins" placeholder="100" min="0">
                </div>
                <div class="form-group">
                    <label>Min Cart Value</label>
                    <input type="number" class="discount-min-cart" placeholder="500" min="0" step="0.01">
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Discount Amount/Percent</label>
                    <input type="number" class="discount-value" placeholder="10" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label>Discount Type</label>
                    <select class="discount-type">
                        <option value="Amount">Amount (₹)</option>
                        <option value="Percent">Percent (%)</option>
                    </select>
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Rule Name</label>
                    <input type="text" class="discount-name" placeholder="e.g., 10% off">
                </div>
            </div>
            <div class="rule-row full">
                <div class="form-group">
                    <label>Description</label>
                    <textarea class="discount-desc" placeholder="Describe this discount rule" rows="2"></textarea>
                </div>
            </div>
            <button type="button" class="remove-rule" onclick="removeRule(this)">Remove Rule</button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    updateDiscountRulesJSON();
}

function updateDiscountRulesJSON() {
    const rules = [];
    document.querySelectorAll('.discount-rule').forEach(rule => {
        rules.push({
            coins: parseInt(rule.querySelector('.discount-coins').value) || 0,
            minCartValue: parseFloat(rule.querySelector('.discount-min-cart').value) || 0,
            discount: parseFloat(rule.querySelector('.discount-value').value) || 0,
            discountType: rule.querySelector('.discount-type').value,
            ruleName: rule.querySelector('.discount-name').value,
            description: rule.querySelector('.discount-desc').value,
        });
    });
    document.getElementById('rewardrally_discount_rules').value = JSON.stringify(rules);
}

// ============ REWARD RULES ============

function addRewardRule() {
    const container = document.getElementById('reward-rules-container');
    const index = container.children.length;
    const html = `
        <div class="reward-rule" data-index="${index}">
            <h4>Reward Rule ${index + 1}</h4>
            <div class="rule-row">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" class="reward-title" placeholder="e.g., Buy Product">
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select class="reward-type" onchange="toggleRewardStepsField(this)">
                        <option value="earn">Earn</option>
                        <option value="redeem">Redeem</option>
                    </select>
                </div>
            </div>
            <div class="rule-row full">
                <div class="form-group">
                    <label>Description</label>
                    <textarea class="reward-desc" placeholder="What users do to earn/redeem" rows="2"></textarea>
                </div>
            </div>
            <div class="rule-row full reward-steps-field" style="display: none;">
                <div class="form-group">
                    <label>Steps (one per line)</label>
                    <textarea class="reward-steps" placeholder="Step 1\nStep 2\nStep 3" rows="3"></textarea>
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Icon URL (optional)</label>
                    <input type="url" class="reward-icon" placeholder="https://...">
                </div>
            </div>
            <button type="button" class="remove-rule" onclick="removeRule(this)">Remove Rule</button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    updateRewardRulesJSON();
}

function updateRewardRulesJSON() {
    const rules = [];
    document.querySelectorAll('.reward-rule').forEach(rule => {
        const type = rule.querySelector('.reward-type').value;
        const ruleObj = {
            title: rule.querySelector('.reward-title').value,
            description: rule.querySelector('.reward-desc').value,
            icon: rule.querySelector('.reward-icon').value || null,
            type: type,
        };

        // Only include steps for 'redeem' type
        if (type === 'redeem') {
            const steps = rule.querySelector('.reward-steps').value
                .split('\n')
                .map(s => s.trim())
                .filter(s => s);
            if (steps.length) {
                ruleObj.steps = steps;
            }
        }

        rules.push(ruleObj);
    });
    document.getElementById('rewardrally_reward_rules').value = JSON.stringify(rules);
}

function toggleRewardStepsField(selectElement) {
    const rewardRule = selectElement.closest('.reward-rule');
    const stepsField = rewardRule.querySelector('.reward-steps-field');
    
    if (selectElement.value === 'redeem') {
        stepsField.style.display = 'block';
    } else {
        stepsField.style.display = 'none';
    }
    
    updateRewardRulesJSON();
}

function removeRule(button) {
    button.closest('.discount-rule, .reward-rule').remove();
    updateDiscountRulesJSON();
    updateRewardRulesJSON();
}

// ============ FORM EVENTS ============

// Save shop details before form submission
document.addEventListener('DOMContentLoaded', () => {
    console.log('🔧 Setting up form handlers...');
    
    const form = document.getElementById('rewardrally-settings-form');
    if (!form) {
        console.warn('⚠️ Settings form not found');
        return;
    }

    console.log('✅ Form found');

    // Handler for form submission
    const handleFormSubmit = async (e) => {
        console.log('📝 Form submit triggered');
        
        // Always update rules first
        updateDiscountRulesJSON();
        updateRewardRulesJSON();
        console.log('✅ Rules updated');

        // Save to API if ShopDetailsService available
        if (window.rewardallyShopId && typeof ShopDetailsService !== 'undefined') {
            console.log('💾 Preparing to save shop details to API...');
            console.log('   Shop ID:', window.rewardallyShopId);
            console.log('   Existing details available:', window.rewardallyShopDetails ? 'Yes' : 'No');
            
            // Prevent form submission temporarily
            e.preventDefault();
            
            try {
                // Build payload from current form values
                const payload = ShopDetailsService.buildShopPayload();
                console.log('📨 Payload built:', payload);
                
                // Save to API (will use existing shop details for merge if available)
                const result = await ShopDetailsService.saveShopDetails(
                    window.rewardallyShopId,
                    payload,
                    window.rewardallyShopDetails  // Pass existing details for merging
                );

                if (result) {
                    console.log('✅ Shop saved to API successfully');
                    console.log('   _id:', result._id);
                    console.log('   Updated at:', result.updatedAt);
                    
                    // Update window with latest details
                    window.rewardallyShopDetails = result;
                    
                    // Show success toast without page reload
                    ShopDetailsService.showToast('✅ Settings saved successfully!', 'success', 4000);
                } else {
                    console.warn('⚠️ API save returned null/false');
                    ShopDetailsService.showToast('❌ Failed to save settings', 'error', 4000);
                }
            } catch (error) {
                console.error('❌ Error saving to API:', error);
                ShopDetailsService.showToast('❌ Error saving settings: ' + error.message, 'error', 4000);
            }
        } else {
            console.log('⚠️ ShopDetailsService not available');
            ShopDetailsService.showToast('⚠️ Shop service not available', 'warning', 4000);
        }
    };

    // Attach submit listener
    form.addEventListener('submit', handleFormSubmit);
    console.log('✅ Form submit handler attached');
});

// Update JSON on form submit for other forms
document.addEventListener('submit', function (e) {
    if (e.target.id !== 'rewardrally-settings-form' && e.target.closest('form')) {
        updateDiscountRulesJSON();
        updateRewardRulesJSON();
    }
});

// Update on input change
document.addEventListener('change', function (e) {
    if (e.target.closest('.discount-rule')) {
        updateDiscountRulesJSON();
    } else if (e.target.closest('.reward-rule')) {
        updateRewardRulesJSON();
    }
});
