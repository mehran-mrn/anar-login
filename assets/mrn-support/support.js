document.querySelectorAll('.mrns[data-support]').forEach(root=>{
    const c=JSON.parse(root.dataset.support), $=selector=>root.querySelector(selector);
    const panel=$('.ms-panel'), dialog=$('dialog'), content=$('.ms-content');
    const storage='mrns2:'+c.uid+':'+c.email+':'+c.product;
    let email=c.email, product=c.product, token='', offset=0, project='', state='active', q='', guest='', last=null;
    const esc=s=>String(s??'').replace(/[&<>"']/g,ch=>'&#'+ch.charCodeAt(0)+';');
    const states={open:'جدید',working:'در حال پیگیری',hold:'معلق',answered:'پاسخ داده شد',closed:'بسته'};
    const signed=()=>!!(c.local||token||c.nonce);
    const key=k=>storage+':'+product+':'+k;
    function remember(value){if(c.uid&&!c.local)try{sessionStorage.setItem(storage,value)}catch{}}
    if(c.uid&&!c.local)try{token=sessionStorage.getItem(storage)||''}catch{}
    function preference(k,value){
        try{if(value!==undefined)localStorage.setItem(key(k),value);return localStorage.getItem(key(k))}catch{return null}
    }
    const button=(action,label,style='ms-soft')=>'<button type="button" class="'+style+'" data-do="'+action+'">'+label+'</button>';
    const close=()=>{dialog.close();content.replaceChildren()};
    const status=()=>dialog.open?$('dialog .ms-status'):$('.ms-status');
    const chip=s=>'<span class="ms-chip '+esc(s)+'">'+states[s]+'</span>';
    const options=(values,current)=>Object.entries(values).map(([v,label])=>'<option value="'+esc(v)+'" '+(v===current?'selected':'')+'>'+esc(label)+'</option>').join('');
    const products=()=>c.uid?'':'<select name="product" aria-label="محصول">'+options(c.products,product)+'</select>';
    const input=(key,label,type='text',value='',max=100)=>'<label>'+label+'<input required type="'+type+'" name="'+key+'" value="'+esc(value)+'" maxlength="'+max+'" '+(type==='text'?'':'dir="ltr"')+'></label>';
    const note='<small>رمز، کد تأیید یا کلید دسترسی نفرستید.</small>';
    const field='<textarea name="body" aria-label="متن پیام" required maxlength="4000" rows="5" placeholder="چه اتفاقی افتاده؟ مراحل انجام کار و متن خطا را بنویسید."></textarea>';
    function modal(title,html){
        content.innerHTML='<div class="ms-bar"><h2>'+title+'</h2>'+button('close','×','ms-x')+'</div>'+html;
        $('dialog .ms-status').textContent='';
        if(!dialog.open)dialog.showModal();
        dialog.scrollTop=0;
        content.querySelector('input,textarea')?.focus();
    }
    async function call(op,data={}){
        const headers={'Content-Type':'application/json'};
        if(c.nonce)headers['X-WP-Nonce']=c.nonce;
        const res=await fetch(c.url,{method:'POST',credentials:c.local||c.nonce?'same-origin':'omit',redirect:'error',referrerPolicy:'no-referrer',headers,
            body:JSON.stringify(c.local?{op,...data}:{op,product,...(op==='news'?{}:{email,token,guest}),...data}),signal:AbortSignal.timeout(25000)});
        const result=await res.json();
        if(!c.local&&res.status===401){token='';remember('');guest='';last=null;close();start()}
        if(!res.ok)throw Error(result.message||'خطا در دریافت پاسخ');
        return result;
    }
    async function run(fn){
        if(root.getAttribute('aria-busy')==='true')return;
        root.setAttribute('aria-busy','true');status().textContent='';
        try{await fn()}catch(e){status().textContent=e.name==='Error'?e.message:'ارتباط برقرار نشد. پیش از ارسال مجدد، صندوق را بررسی کنید.'}
        finally{root.removeAttribute('aria-busy')}
    }
    function bar(){
        return '<div class="ms-bar"><h2>تیکت‌های من</h2><div class="ms-actions">'+
            (c.guide?'<a href="'+esc(c.guide)+'" target="_blank" rel="noopener noreferrer">راهنما و پرسش‌های عمومی ↗</a>':'')+
            button('news','اطلاعیه‌ها')+button('new','＋ تیکت جدید','ms-primary')+'</div></div>';
    }
    function tabs(counts){
        return '<nav class="ms-tabs">'+['active','history'].map(k=>button(k,(k==='active'?'تیکت‌های باز':'همه سوابق')+(counts?' <b>'+Number(counts[k])+'</b>':''),(state===k||(k==='history'&&state!=='active'))?'active':'')).join('')+'</nav>';
    }
    function rows(items){
        return '<div class="ms-row ms-head"><span>شماره و موضوع</span><span>پروژه</span><span>وضعیت</span><span>آخرین تغییر</span></div>'+
        items.map(t=>'<button type="button" class="ms-row" data-do="read:'+Number(t.id)+'"><span><small>#'+Number(t.id)+'</small><strong>'+esc(t.subject)+'</strong> '+
            (t.unread?'<b class="ms-unread" aria-label="'+Number(t.unread)+' پاسخ خوانده‌نشده">'+Number(t.unread)+' پاسخ جدید</b>':'')+
            '</span><bdi>'+esc(t.site.replace(/^https?:\/\//,''))+'</bdi>'+chip(t.state)+'<time dir="ltr">'+esc(t.updated.slice(0,16))+'</time></button>').join('');
    }
    function start(){
        panel.innerHTML=bar()+'<section class="ms-card">'+tabs()+
            (last?rows([last]):'<div class="ms-empty"><svg width="54" height="54" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"><path d="M7 8h34v25H24L13 41v-8H7zM14 17h20M14 24h13"/></svg><h3>پیگیری درخواست‌های قبلی</h3><p>برای دیدن گفتگوهای خصوصی، ایمیل خود را یک بار در این نشست تأیید کنید.</p></div>')+
            '<div class="ms-center">'+button('login','مشاهدهٔ سوابق','ms-primary')+'</div></section>';
    }
    function login(){
        modal('مشاهدهٔ سوابق','<form data-op="code">'+(c.uid?'<p>کد ورود به <bdi>'+esc(c.email)+'</bdi> ارسال می‌شود.</p>':input('email','ایمیل حساب','email',email))+
            '<small>با درخواست کد، ایمیل شما به MRNWP ارسال می‌شود. در این نشست، صندوق با باز شدن صفحه به‌روز می‌شود.</small><button>دریافت کد ورود</button></form>');
    }
    async function list(){
        if(!signed())return start();
        const r=await call('list',{offset:String(offset),project,state,q});
        const sites=Object.fromEntries((r.sites||[]).map(site=>[site,site.replace(/^https?:\/\//,'')]));
        const total=Number(r.total??r.items.length);
        panel.innerHTML=bar()+'<section class="ms-card">'+tabs(r.counts)+
            (c.local?'<small>سوابق این سایت از زمان فعال شدن ذخیره محلی نمایش داده می‌شود. برای دریافت آخرین پاسخ، تیکت را باز کنید.</small>':'')+
            '<form class="ms-tools" data-op="search"><input type="search" aria-label="جستجو در تیکت‌ها" name="q" value="'+esc(q)+'" placeholder="جستجوی موضوع، پیام یا شماره…" maxlength="120">'+products()+
            (Object.keys(sites).length>1||project?'<select name="project" aria-label="پروژه">'+options({'':'همه پروژه‌ها',...sites},project)+'</select>':'')+
            '<select name="state" aria-label="وضعیت">'+options({active:'همه بازها',history:'همه وضعیت‌ها',...states},state)+'</select><button>جستجو</button></form>'+
            (r.items.length?rows(r.items):'<div class="ms-empty">تیکتی در این فهرست نیست.</div>')+
            '<div class="ms-bar"><small>'+total+' تیکت</small><div class="ms-actions">'+(offset?button('prev','قبلی'):'')+(offset+20<total?button('next','بعدی'):'')+button('reset','پاک کردن فیلترها')+button('refresh',c.local?'بازخوانی فهرست محلی':'به‌روزرسانی')+(token?button('logout','خروج'):'')+'</div></div></section>';
    }
    function create(){
        const identity=c.uid?'<div class="ms-id"><bdi>'+esc(c.site)+'</bdi><bdi>'+esc(c.email)+'</bdi></div>':
        '<div class="ms-fields"><label>محصول'+products()+'</label>'+(!c.name?input('name','نام'):'')+(!c.nonce?input('email','ایمیل پیگیری','email',email):'')+
        (project?'<bdi>'+esc(project)+'</bdi>':input('site','نشانی سایت پروژه','url','',500))+'</div>';
        modal('تیکت جدید','<form data-op="new">'+identity+input('subject','موضوع','text','',180)+'<label>شرح درخواست'+field+'</label>'+note+
            (c.local?'':'<div class="ms-disclosure">با ارسال تیکت، نام، ایمیل و نشانی سایت برای پیگیری'+(c.info?' و نسخه‌های زیر برای تشخیص ناسازگاری':'')+' به MRNWP فرستاده می‌شوند.'+
            (c.info?'<bdi>'+esc(c.info)+'</bdi>':'')+(!signed()?'پس از تأیید لینک ایمیل، در صورت نیاز حساب ساخته می‌شود.':'')+'</div>')+
            '<div class="ms-actions"><button>ارسال تیکت</button>'+button('close','انصراف')+'</div></form>');
    }
    async function read(id){
        const r=await call('read',{id:String(id)}), t=r.ticket;
        if(!signed())last=t;
        panel.innerHTML='<div class="ms-bar">'+button('list','→ تیکت‌های من')+button('read:'+Number(id),'به‌روزرسانی')+'</div>'+
            '<div class="ms-split"><section class="ms-card"><h2><bdi>#'+Number(id)+'</bdi>　'+esc(t.subject)+'</h2><div class="ms-thread">'+
            r.messages.map(m=>'<article class="ms-msg '+(+m.team?'':'mine')+'"><div><strong>'+(+m.team?'پشتیبانی':'شما')+'</strong><time dir="ltr">'+esc(m.created.slice(0,16))+'</time></div><p dir="auto">'+esc(m.body)+'</p></article>').join('')+'</div>'+
            (t.state==='closed'?'<p>این گفتگو بسته شده است.</p>':'<form data-op="reply" data-id="'+Number(id)+'"><textarea aria-label="پاسخ شما" name="body" required rows="3" maxlength="4000" placeholder="پاسخ خود را بنویسید…"></textarea><button>ارسال پاسخ</button></form>')+
            '</section><aside class="ms-card">'+chip(t.state)+'<small>محصول</small>'+esc(c.products[t.product])+'<small>پروژه</small><bdi>'+esc(t.site)+'</bdi><small>آخرین تغییر</small><bdi>'+esc(t.updated)+'</bdi>'+
            (!signed()?'<p class="ms-warning">'+(last.sent===false?'ارسال لینک ناموفق بود.':'برای نگهداری این تیکت در سوابق، لینک ایمیل را تأیید کنید.')+' دسترسی مهمان محدود به همین صفحه است.</p>':'')+'</aside></div>';
        if(r.cached)status().textContent='به‌روزرسانی انجام نشد. آخرین نسخه ذخیره‌شده در این سایت را می‌بینید.';
        const thread=$('.ms-thread');thread.scrollTop=thread.scrollHeight;
    }
    let notices=[];
    function displayNews(){
        modal('اطلاعیه‌های مهم','<div class="ms-feed">'+notices.filter(n=>!preference(n.id)).map(n=>'<article class="ms-msg"><p>'+esc(n.text)+'</p>'+button('dismiss:'+n.id,'خواندم')+'</article>').join('')+'</div>'+
            '<p>فقط نام محصول برای بررسی اطلاعیه‌ها به mrnwp.ir ارسال می‌شود.</p>'+button('check','بررسی اطلاعیه‌ها')+'<label><input type="checkbox" name="auto" '+(preference('auto')==='1'?'checked':'')+'> بررسی خودکار هنگام باز شدن این صفحه</label>');
    }
    async function checkNews(){
        notices=(await call('news')).news;
        if($('.ms-feed')&&dialog.open){
            displayNews();if(!$('.ms-feed').children.length)$('.ms-feed').textContent='اطلاعیه تازه‌ای ندارید.';
        }
        const b=$('[data-do="news"]');if(b)b.textContent=notices.some(n=>!preference(n.id))?'اطلاعیه‌ها •':'اطلاعیه‌ها';
    }
    root.addEventListener('submit',e=>{
        const f=e.target;if(!f.dataset.op)return;
        e.preventDefault();
        run(async()=>{
            const op=f.dataset.op, data=Object.fromEntries(new FormData(f));
            if(op==='search'){
                q=data.q.trim();state=data.state;project=data.project||'';offset=0;return list();
            }
            if(op==='code'){
                email=c.email||data.email||email;
                await call(op);
                modal('تأیید ایمیل','<form data-op="verify">'+input('pin','کد هشت‌رقمی فرستاده‌شده به '+esc(email),'tel','',8)+'<button>ورود به صندوق</button>'+button('login','ارسال مجدد')+'</form>');
            }else if(op==='verify'){
                token=(await call(op,data)).token;remember(token);guest='';last=null;close();await list();
            }else{
                if(op==='new'){
                    email=c.email||data.email||email;product=data.product||product;
                    Object.assign(data,{email,site:c.site||project||data.site,name:c.name||data.name,diagnostics:c.info,accountConsent:'yes'});
                }else data.id=f.dataset.id;
                const r=await call(op,data);
                if(r.guest)guest=r.guest;
                close();panel.innerHTML=button('read:'+Number(r.id),'باز کردن تیکت ثبت‌شده');
                await read(r.id);
                if(r.sent===false && $('.ms-warning'))$('.ms-warning').textContent='تیکت ثبت شد اما ایمیل تأیید ارسال نشد. صفحه را باز نگه دارید.';
            }
        });
    });
    root.addEventListener('change',e=>{
        const el=e.target;
        if(el.name==='auto'){preference('auto',el.checked?'1':'0');if(el.checked)run(checkNews)}
        if(el.closest('[data-op="search"]')&&el.tagName==='SELECT'){
            if(el.name==='product'){product=el.value;project='';offset=0;run(list)}
            else el.form.requestSubmit();
        }
    });
    root.addEventListener('click',e=>{
        const b=e.target.closest('[data-do]');if(!b)return;
        const [action,id]=b.dataset.do.split(':');
        run(async()=>{
            if(action==='close')close();
            if(action==='new')create();
            if(action==='login')login();
            if(action==='news')displayNews();
            if(action==='check')await checkNews();
            if(action==='dismiss'){preference(id,'1');b.closest('article').remove()}
            if(action==='read')await read(id);
            if(action==='logout'){try{await call('logout')}finally{remember('');token='';guest='';last=null;start()}}
            if(['history','active','list','refresh','prev','next','reset'].includes(action)){
                if(!signed())return action==='list'?start():login();
                if(action==='reset'){project='';q='';state='history';offset=0}
                if(['active','history'].includes(action)){state=action;offset=0}
                if(action==='next')offset+=20;
                if(action==='prev')offset=Math.max(0,offset-20);
                await list();
            }
        });
    });
    if(!c.local)start();else panel.innerHTML=bar();
    run(async()=>{if(signed())await list();if(preference('auto')==='1')await checkNews()});
});
