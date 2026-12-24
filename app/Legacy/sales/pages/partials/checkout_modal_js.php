<script>
(function(){
    'use strict';
    var ckTplId=null,ckPlanId=null;
    var tpls={'landing-page':{name:'Landing Page',price:<?= $prices['landing'] ?>},'full-site':{name:'Full Website',price:<?= $prices['full'] ?>}};
    var plans={
        essential:{name:'Essential',price:47,icon:'fas fa-circle',bg:'linear-gradient(135deg,#10B981,#059669)',desc:'Professional hosting & basic support'},
        growth:{name:'Growth',price:147,icon:'fas fa-star',bg:'linear-gradient(135deg,#F59E0B,#D97706)',desc:'AI chatbot, priority support, analytics',rec:true},
        pro:{name:'Pro',price:297,icon:'fas fa-crown',bg:'linear-gradient(135deg,#8B5CF6,#7C3AED)',desc:'Unlimited access & 24/7 support'}
    };

    window.openCheckoutModal=function(tid){
        ckTplId=tid;ckPlanId=null;
        var t=tpls[tid];if(!t)return;
        document.getElementById('ck-tpl-name').textContent=t.name;
        document.getElementById('ck-sum-tpl').textContent='$'+t.price;
        document.getElementById('ck-sum-total').textContent='$'+t.price;
        document.getElementById('ck-sum-care').textContent='Select a plan';
        document.getElementById('ck-disclosure').style.display='none';
        document.getElementById('checkout-step-1').style.display='';
        document.getElementById('checkout-step-2').style.display='none';
        document.getElementById('ck-step1-error').classList.add('hidden');
        document.getElementById('ck-error').classList.add('hidden');
        buildPlans();
        document.getElementById('checkout-modal').style.display='flex';
        document.body.style.overflow='hidden';
    };
    window.closeCheckoutModal=function(){
        document.getElementById('checkout-modal').style.display='none';
        document.body.style.overflow='auto';
    };
    window.goToCheckoutStep2=function(){
        var n=document.getElementById('ck-name').value.trim();
        var e=document.getElementById('ck-email').value.trim();
        var err=document.getElementById('ck-step1-error');
        if(!n||!e){err.textContent='Name and email are required.';err.classList.remove('hidden');return;}
        if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e)){err.textContent='Please enter a valid email.';err.classList.remove('hidden');return;}
        err.classList.add('hidden');
        document.getElementById('checkout-step-1').style.display='none';
        document.getElementById('checkout-step-2').style.display='';
    };
    window.backToCheckoutStep1=function(){
        document.getElementById('checkout-step-2').style.display='none';
        document.getElementById('checkout-step-1').style.display='';
    };

    function buildPlans(){
        var c=document.getElementById('ck-care-plans');c.innerHTML='';
        ['essential','growth','pro'].forEach(function(id){
            var p=plans[id],d=document.createElement('div');
            d.className='ck-plan';
            d.onclick=function(){selPlan(id,d);};
            d.innerHTML='<div class="ck-plan-icon" style="background:'+p.bg+'"><i class="'+p.icon+'"></i></div>'
                +'<div style="flex:1"><div style="font-weight:600">'+p.name+(p.rec?' <span style="color:#818cf8;font-size:.8rem">\u2605 Recommended</span>':'')+'</div>'
                +'<div style="color:#818cf8;font-weight:700">$'+p.price+'/month</div>'
                +'<div style="color:#9ca3af;font-size:.85rem">'+p.desc+'</div></div>';
            c.appendChild(d);
        });
    }

    function selPlan(id,el){
        ckPlanId=id;var p=plans[id],t=tpls[ckTplId];
        document.querySelectorAll('.ck-plan').forEach(function(o){o.classList.remove('selected');});
        el.classList.add('selected');
        document.getElementById('ck-sum-care').textContent='$'+p.price+'/mo';
        document.getElementById('ck-sum-total').textContent='$'+t.price;
        var disc=document.getElementById('ck-disclosure');disc.style.display='';
        var sd=new Date();sd.setMonth(sd.getMonth()+1);
        document.getElementById('ck-start-date').textContent=sd.toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'});
        document.getElementById('ck-mo-charge').textContent='$'+p.price;
    }

    window.proceedToStripeCheckout=function(){
        if(!ckPlanId){alert('Please select a hosting plan.');return;}
        var btn=document.getElementById('ck-pay-btn'),orig=btn.innerHTML;
        btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Creating checkout...';btn.disabled=true;
        var errEl=document.getElementById('ck-error');errEl.classList.add('hidden');
        fetch('/api/create_lead_and_checkout.php',{
            method:'POST',headers:{'Content-Type':'application/json'},
            body:JSON.stringify({
                name:document.getElementById('ck-name').value.trim(),
                email:document.getElementById('ck-email').value.trim(),
                phone:document.getElementById('ck-phone').value.trim(),
                template_id:ckTplId,
                care_plan_id:ckPlanId,
                industry:'<?= htmlspecialchars($industry ?? "lawyers") ?>'
            })
        }).then(function(r){return r.json();}).then(function(data){
            if(data.success){window.location.href=data.checkout_url;}
            else{errEl.textContent=data.message||'Error. Please try again.';errEl.classList.remove('hidden');}
        }).catch(function(){
            errEl.textContent='Connection error. Please try again.';errEl.classList.remove('hidden');
        }).finally(function(){btn.innerHTML=orig;btn.disabled=false;});
    };

    // Close on backdrop click
    document.getElementById('checkout-modal').addEventListener('click',function(e){
        if(e.target===this)closeCheckoutModal();
    });
})();
</script>
