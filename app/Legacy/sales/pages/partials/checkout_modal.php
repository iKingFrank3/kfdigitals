<!-- Checkout Modal -->
<div id="checkout-modal" class="modal-overlay" style="display:none;">
    <div class="glass rounded-2xl p-8 max-w-lg w-full mx-4 relative" style="max-height:90vh;overflow-y:auto;">
        <button onclick="closeCheckoutModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times text-xl"></i></button>

        <!-- Step 1: User Info -->
        <div id="checkout-step-1">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-xl bg-green-500/20 flex items-center justify-center"><i class="fas fa-shopping-cart text-green-400"></i></div>
                <div>
                    <h3 class="font-bold text-lg">Purchase <span id="ck-tpl-name"></span></h3>
                    <p class="text-gray-400 text-sm">Step 1 of 2 — Your details</p>
                </div>
            </div>
            <div class="space-y-4 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Business / Full Name *</label>
                    <input type="text" id="ck-name" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 focus:outline-none" placeholder="e.g. Meridian Family Law Group" value="<?= $isLoggedIn ? htmlspecialchars($prospect['business_name'] ?? '') : '' ?>">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Email Address *</label>
                    <input type="email" id="ck-email" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 focus:outline-none" placeholder="you@business.com" value="<?= $isLoggedIn ? htmlspecialchars($prospect['email'] ?? '') : '' ?>">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Phone</label>
                    <input type="tel" id="ck-phone" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 focus:outline-none" placeholder="(555) 123-4567" value="<?= $isLoggedIn ? htmlspecialchars($prospect['phone'] ?? '') : '' ?>">
                </div>
            </div>
            <div id="ck-step1-error" class="hidden text-center text-sm py-2 rounded-lg bg-red-500/10 text-red-400 mb-3"></div>
            <button onclick="goToCheckoutStep2()" class="w-full py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
                Next: Select Hosting Plan <i class="fas fa-arrow-right"></i>
            </button>
        </div>

        <!-- Step 2: Care Plan Selection -->
        <div id="checkout-step-2" style="display:none;">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-xl bg-green-500/20 flex items-center justify-center"><i class="fas fa-server text-green-400"></i></div>
                <div>
                    <h3 class="font-bold text-lg">Select Hosting Plan</h3>
                    <p class="text-gray-400 text-sm">Step 2 of 2 — Required with every template</p>
                </div>
            </div>
            <div id="ck-care-plans" class="space-y-3 mb-6"></div>
            <div class="glass rounded-xl p-4 mb-4 border border-white/10">
                <div class="flex justify-between text-sm mb-2">
                    <span class="text-gray-400">Template (one-time)</span>
                    <span id="ck-sum-tpl" class="font-semibold"></span>
                </div>
                <div class="flex justify-between text-sm mb-2">
                    <span class="text-gray-400">Hosting (monthly)</span>
                    <span id="ck-sum-care" class="font-semibold text-brand-400">Select a plan</span>
                </div>
                <div class="border-t border-white/10 pt-2 mt-2 flex justify-between">
                    <span class="font-bold">Due today</span>
                    <span id="ck-sum-total" class="font-bold text-lg"></span>
                </div>
            </div>
            <div id="ck-disclosure" class="glass rounded-xl p-3 mb-4 border border-brand-500/20 text-xs text-gray-400" style="display:none;">
                <i class="fas fa-info-circle text-brand-400 mr-1"></i>
                Your hosting subscription of <strong id="ck-mo-charge" class="text-white"></strong>/mo begins on <strong id="ck-start-date" class="text-white"></strong>. Cancel anytime.
            </div>
            <div class="flex gap-3">
                <button onclick="backToCheckoutStep1()" class="px-4 py-3 rounded-xl border border-white/10 text-gray-400 hover:text-white hover:border-white/20 transition-colors"><i class="fas fa-arrow-left"></i></button>
                <button id="ck-pay-btn" onclick="proceedToStripeCheckout()" class="flex-1 py-3 rounded-xl bg-green-500 text-white font-semibold hover:bg-green-600 transition-colors flex items-center justify-center gap-2"><i class="fas fa-lock"></i> Proceed to Checkout</button>
            </div>
            <div id="ck-error" class="hidden text-center text-sm py-2 rounded-lg bg-red-500/10 text-red-400 mt-3"></div>
        </div>
    </div>
</div>

<style>
.ck-plan{background:rgba(255,255,255,0.05);border:2px solid rgba(255,255,255,0.1);border-radius:12px;padding:1rem;cursor:pointer;transition:all .3s;display:flex;align-items:center;gap:1rem;}
.ck-plan:hover{background:rgba(255,255,255,0.08);border-color:rgba(99,102,241,0.5);}
.ck-plan.selected{background:linear-gradient(135deg,rgba(99,102,241,0.15),rgba(139,92,246,0.15));border-color:#6366f1;}
.ck-plan-icon{width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;color:#fff;}
</style>
