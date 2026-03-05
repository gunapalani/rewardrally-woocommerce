if (!window?.RewardRallyService) {
  window.RewardRallyService = {
    RR_API_BASE: "https://stage-gamificationapi.rewardrally.in/",
    RR_REDEMPTION_URL: "https://stage-gamificationredemption.rewardrally.in/api/",
    RR_CDN_BASE: "https://stage-blogs.rewardrally.in",


    fetchShopCredentials: async function (shopId) {
      try {
        const response = await fetch(`${this.RR_API_BASE}v1/shopify/shopId/${shopId}`);
        const { data } = await response.json();
        return data;
      } catch (error) {
        console.error("Error loading credentials:", error);
        return null;
      }
    },

    fetchUserBalance: async function (userId, appId, rrToken) {
      try {
        const response = await fetch(`${this.RR_REDEMPTION_URL}VirtualMoneyBalance/userbalance`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Authorization: `Bearer ${rrToken}`,
          },
          body: JSON.stringify({ gamificationUserId: userId, gamificationApplicationId: appId }),
        });
        return await response.json();
      } catch (error) {
        console.error("Error fetching user balance:", error);
        return null;
      }
    },

    updateWalletBalance: async function (payload, rrToken) {
      try {
        const response = await fetch(`${this.RR_REDEMPTION_URL}VirtualMoneyBalance/updateUserBalance`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Authorization: `Bearer ${rrToken}`,
          },
          body: JSON.stringify(payload),
        });
        const result = await response.json();
        return result?.data;
      } catch (error) {
        console.error("Error updating wallet balance:", error);
        return null;
      }
    },

    createDiscountCode: async function (payload, rrToken) {
      try {
        const response = await fetch(`${this.RR_API_BASE}v1/shopify/create-discount`, {
          method: "POST",
          headers: {
            Authorization: `Bearer ${rrToken}`,
            "Content-Type": "application/json",
          },
          body: JSON.stringify(payload),
        });
        const result = await response.json();
        return result?.data?.codeDiscount?.title;
      } catch (error) {
        console.error("Error creating discount code:", error);
        return null;
      }
    },

    getUserCurrentTier: async function (rrToken, userId, appId) {
      try {
        const payload = { userId: userId, appId: appId };
        const response = await fetch(`${this.RR_API_BASE}v1/vipTiers/currentTier/userId`, {
          method: "POST",
          headers: {
            Authorization: `Bearer ${rrToken}`,
            "Content-Type": "application/json",
          },
          body: JSON.stringify(payload),
        });
        const data = await response.json();
        return data.data?.currentTier?._id || null;
      } catch (error) {
        console.error("Error fetching user current tier:", error);
        return null;
      }
    },

    createUserIfNotExist: async function (rrToken, payload) {
      try {
        const response = await fetch(`${this.RR_API_BASE}users/addUser`, {
          method: "POST",
          headers: {
            Authorization: `Bearer ${rrToken}`,
            "Content-Type": "application/json",
          },
          body: JSON.stringify(payload),
        });
        const data = await response.json();
        return data || null;
      } catch (error) {
        console.error("Error creating user:", error);
        return null;
      }
    },

    triggerGameAction: async function (rrToken, payload) {
      try {
        const triggerResponse = await fetch(`${this.RR_API_BASE}userCompletedGame/triggerGameAction`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${rrToken}`,
          },
          body: JSON.stringify(payload),
        });
        return await triggerResponse.json();
      } catch (error) {
        console.error('Error triggering game action:', error);
      }
    },

    fetchShopifyCustomer: async function (customerId, shopId) {
      try {
        const response = await fetch(
          `${this.RR_API_BASE}v1/shopify/customer/${customerId}/${shopId}`,
          {
            method: "GET",
            headers: { "Content-Type": "application/json" },
          },
        );

        if (!response.ok) {
          console.warn(
            `Failed to fetch customer ${customerId}:`,
            response.statusText,
          );
          return null;
        }

        const data = await response.json();
        return data?.data || null;
      } catch (error) {
        console.warn("Error fetching Shopify customer:", error);
        return null;
      }
    },

    getMembershipDetails: async function (rrToken, shopId, customerId) {
      try {
        const response = await fetch(`${this.RR_API_BASE}v1/memberships/get-membership/shop/${shopId}/customer/${customerId}`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${rrToken}`,
          },
        });
        return await response.json();
      } catch (error) {
        console.error('Error fetching membership details:', error);
        return null;
      }
    },

    createOrUpdateUser: async function (rrToken, userId, appId, userPayload) {
      try {
        // Try to fetch existing user
        const getUserResponse = await fetch(`${this.RR_API_BASE}users/${userId}/${appId}`, {
          method: 'GET',
          headers: { Authorization: `Bearer ${rrToken}` },
        });

        let method, endpoint;
        if ((await getUserResponse.json())?.data != null) {
          // User exists - update
          method = 'PUT';
          endpoint = `${this.RR_API_BASE}v1/users/update/${userId}/application/${appId}`;
        } else {
          // User doesn't exist - create
          method = 'POST';
          endpoint = `${this.RR_API_BASE}v1/users/addUser`;
        }

        const response = await fetch(endpoint, {
          method,
          headers: {
            Authorization: `Bearer ${rrToken}`,
            'Content-Type': 'application/json',
          },
          body: JSON.stringify(userPayload),
        });

        if (!response.ok) {
          console.error(`Failed to ${method === 'POST' ? 'create' : 'update'} user:`, response.statusText);
          return null;
        }

        const data = await response.json();
        return data || null;
      } catch (error) {
        console.error('Error in createOrUpdateUser:', error);
        return null;
      }
    },


    openFloatingIcon: function (event) {
      event.preventDefault();
      const floatingIcon = document.getElementById('reward-rally-floating-icon');
      const button = floatingIcon?.querySelector('button');
      if (button) {
        button.click();
        return;
      }
      document.dispatchEvent(new CustomEvent('openRewardRally', { bubbles: true }));
    },

    shopifyLoginButtonHandler: function () {
      const loginButton = document.getElementById('kp-login-button-header-logo');
      if (loginButton) {
        loginButton.click();
      } else {
        window.location.href = "/account/login";
        console.error('Login button not found');
      }
    }
  };
}