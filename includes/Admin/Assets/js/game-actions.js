/**
 * Game Actions Logic
 */

function fetchGameActions(applicationId) {
    console.log('🎮 Fetching game actions for application:', applicationId);

    // Get token from localStorage
    const rrToken = localStorage.getItem('rewardrally_access_token');

    if (!rrToken) {
        console.warn('⚠️ No access token found in localStorage');
        return;
    }

    const apiUrl = `https://stage-gamificationapi.rewardrally.in/v1/gameAction/application/${applicationId}`;

    console.log('📤 Fetching from:', apiUrl);
    console.log('🔐 Using Bearer token');

    fetch(apiUrl, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${rrToken}`,
        },
    })
        .then(response => {
            console.log('📥 Game Actions Response Status:', response.status);

            if (!response.ok) {
                throw new Error(`Failed to fetch game actions. Status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('✅ Game Actions Data:', data);

            // Populate dropdowns with game actions
            if (data && data.data && Array.isArray(data.data)) {
                populateGameActionDropdowns(data.data);
            }
        })
        .catch(error => {
            console.error('⚠️ Error fetching game actions:', error);
            // Don't block form display if game actions fail to load
        });
}

function populateGameActionDropdowns(gameActions) {
    console.log('📋 Populating dropdowns with', gameActions.length, 'game actions');

    // Get both dropdowns
    const dropdown1 = document.getElementById('rewardrally_game_action_1');
    const dropdown2 = document.getElementById('rewardrally_game_action_2');

    if (!dropdown1 || !dropdown2) {
        console.warn('⚠️ Game action dropdowns not found in DOM');
        return;
    }

    // Get saved values from injected window object
    const saved1 = window.rewardallyGameActions?.saved1 || '';
    const saved2 = window.rewardallyGameActions?.saved2 || '';

    console.log('💾 Saved values:', { saved1, saved2 });

    // Clear existing options (keep the default)
    while (dropdown1.options.length > 1) {
        dropdown1.remove(1);
    }
    while (dropdown2.options.length > 1) {
        dropdown2.remove(1);
    }

    // Add options from gameActions array
    gameActions.forEach(action => {
        const optionText = `${action.name} - ${action.points} points`;

        // Create option for dropdown 1
        const option1 = document.createElement('option');
        option1.value = action._id;
        option1.textContent = optionText;
        option1.dataset.actionId = action._id;
        if (action._id === saved1) {
            option1.selected = true;
            console.log('✅ Selected option 1:', optionText);
        }
        dropdown1.appendChild(option1);

        // Create option for dropdown 2
        const option2 = document.createElement('option');
        option2.value = action._id;
        option2.textContent = optionText;
        option2.dataset.actionId = action._id;
        if (action._id === saved2) {
            option2.selected = true;
            console.log('✅ Selected option 2:', optionText);
        }
        dropdown2.appendChild(option2);

    });

    console.log('🎉 Game actions dropdown populated successfully');
}
