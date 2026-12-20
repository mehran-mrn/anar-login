document.querySelectorAll('.mrns[data-support]').forEach(root=>{
    const c=JSON.parse(root.dataset.support), $=selector=>root.querySelector(selector);
    const panel=$('.ms-panel'), status=$('.ms-status'), auto=$('.ms-auto'), feed=$('.ms-feed');
    let product=c.product,email='',token='',offset=0,project='',guest='',sent=true;
    const key=()=> 'mrns:'+ (c.uid||'visitor')+':'+product+':';
    const get=k=>{try{return localStorage.getItem(key()+k)}catch{return null}};
    const set=(k,v)=>{try{localStorage.setItem(key()+k,v)}catch{status.textContent='ذخیره تنظیمات مرورگر ممکن نیست.'}};
    const esc=s=>String(s??'').replace(/[&<>"']/g,ch=>'&#'+ch.charCodeAt(0)+';');
    const states={open:'منتظر پشتیبانی',answered:'پاسخ جدید',closed:'بسته'};
    const btn=(action,label)=>'<button type="button" class="ms-soft" data-do="'+action+'">'+label+'</button>';
    const form=(op,html,label)=>'<form data-op="'+op+'">'+html+'<button>'+label+'</button></form>';
    const field=(k,label,v='',type='text',len=100)=>'<label>'+label+'<input required type="'+type+'" name="'+k+'" maxlength="'+len+'" value="'+esc(v)+'" '+(type==='text'?'':'dir="ltr"')+'></label>';
    const body='<label>پیام شما<textarea required name="body" rows="5" maxlength="4000" placeholder="رمز ورود، کد تأیید و کلیدهای دسترسی را ننویسید."></textarea></label>';
    async function call(op,data={}){
        const res=await fetch(c.url,{method:'POST',credentials:c.nonce?'same-origin':'omit',redirect:'error',referrerPolicy:'no-referrer',headers:{'Content-Type':'application/json',...(c.nonce?{'X-WP-Nonce':c.nonce}:{})},body:JSON.stringify({op,product,...(op==='news'?{}:{email,token,guest}),...data}),signal:AbortSignal.timeout(20000)});
        const result=await res.json();
        if(res.status===401){token='';guest='';login()}
        if(!res.ok)throw Error(result.message||'خطا در دریافت پاسخ');
        return result;
    }
    async function run(fn){
        if(root.getAttribute('aria-busy')==='true')return;
        root.setAttribute('aria-busy','true');status.textContent='';
        try{await fn()}catch(e){status.textContent=e.name==='Error'?e.message:'ارتباط برقرار نشد. اینترنت را بررسی کنید و پیش از ارسال مجدد، درخواست‌ها را ببینید.'}
        finally{root.setAttribute('aria-busy','false')}
    }
    async function news(){
        const r=await call('news');
        feed.innerHTML=r.news.filter(n=>!get(n.id)).map(n=>'<div class="ms-msg">'+esc(n.text)+'<br>'+btn('dismiss:'+n.id,'خواندم')+'</div>').join('')||'<p>اطلاعیه تازه‌ای ندارید.</p>';
    }
    function start(){
        guest='';token='';offset=0;project='';
        panel.innerHTML='<p>درخواست خود را بدون ورود ثبت کنید. برای پیگیری، لینک تأیید را به ایمیل شما می‌فرستیم.</p><div class="ms-line"><button data-do="new">+ درخواست جدید</button>'+btn('login','درخواست‌های من')+'</div>';
        auto.checked=get('auto')==='1';
    }
    function login(){
        const options=Object.entries(c.products).map(([id,label])=>'<option value="'+id+'" '+(id===product?'selected':'')+'>'+esc(label)+'</option>').join('');
        panel.innerHTML=form('code',(c.uid?'':'<label>محصول<select name="product">'+options+'</select></label>')+
            '<p>برای مشاهده سابقه خصوصی، با کد یک‌بارمصرف وارد شوید.</p>'+field('email','ایمیل شما',email||c.email,'email')+
            '<small>با درخواست کد، ایمیل و نام محصول برای ورود به بخش پشتیبانی به mrnwp.ir ارسال می‌شود. اعتبار ورود یک ساعت است.</small>','دریافت کد ورود')+btn('start','بازگشت');
        auto.checked=get('auto')==='1';
    }
    function productPicker(){
        return '<label>محصول<select name="product">'+Object.entries(c.products).map(([id,label])=>'<option value="'+id+'" '+(id===product?'selected':'')+'>'+esc(label)+'</option>').join('')+'</select></label>';
    }
    async function list(){
        const r=await call('list',{offset:String(offset),project});
        const projects=r.sites?.length?'<label>پروژه<select name="project"><option value="">همه سایت‌ها</option>'+r.sites.map(site=>'<option '+(site===project?'selected':'')+'>'+esc(site)+'</option>').join('')+'</select></label>':'';
        panel.innerHTML=(c.uid?'':productPicker())+projects+'<div class="ms-line"><button data-do="new">+ درخواست جدید</button>'+(c.nonce?'':btn('logout','خروج'))+'</div>'+
            '<small>'+esc(email)+' ・ '+esc(c.products[product])+'</small>'+
            (r.items.map(t=>'<button class="ms-row" data-do="read:'+t.id+'">#'+t.id+'　'+esc(t.subject)+'<br><small>'+states[t.state]+' ・ '+esc(t.updated)+' ・ '+esc(t.site)+'</small></button>').join('')||'<p>هنوز درخواستی در این صفحه ندارید.</p>')+
            (offset?btn('prev','قبلی'):'')+(r.items.length===20?btn('next','بعدی'):'')+btn('list','به‌روزرسانی');
    }
    function create(){
        const quick=!token&&!c.nonce;
        panel.innerHTML=btn(quick?'start':'list','بازگشت')+form('new',(quick?((c.uid?'':productPicker())+field('email','ایمیل پیگیری',email||c.email,'email')):'')+field('name','نام',c.name)+field('site','نشانی سایت پروژه',project||c.site,'url',500)+field('subject','موضوع','','text',180)+body+
            (c.info?'<label><input type="checkbox" name="diagnostics" value="'+esc(c.info)+'"> ارسال نسخه‌ها برای عیب‌یابی <bdi>'+esc(c.info)+'</bdi></label>':'')+
            '<label><input type="checkbox" name="accountConsent" value="yes" required> با ارسال این اطلاعات به پشتیبانی MRNWP و ایجاد حساب در صورت نیاز پس از تأیید ایمیل موافقم.</label>','ارسال درخواست');
    }
    async function read(id){
        const r=await call('read',{id:String(id)});
        panel.innerHTML=(guest?btn('start','پایان گفتگو')+'<p>درخواست ثبت شد. '+(sent?'برای ثبت در حساب، لینک ایمیل را تأیید کنید.':'ارسال لینک ناموفق بود. این صفحه را باز نگه دارید.')+' دسترسی مهمان تا تأیید یا بستن صفحه و حداکثر یک روز است.</p>':btn('list','درخواست‌های من'))+'<h3>'+esc(r.ticket.subject)+'</h3>'+
            r.messages.map(m=>'<div class="ms-msg '+(+m.team?'ms-team':'')+'"><strong>'+(+m.team?'پشتیبانی':'شما')+'</strong>　'+esc(m.created)+'<br>'+esc(m.body)+'</div>').join('')+
            (r.ticket.state==='closed'?'<p>این درخواست بسته شده است.</p>':form('reply','<input type="hidden" name="id" value="'+esc(id)+'">'+body,'ارسال پاسخ'));
    }
    panel.onsubmit=e=>{
        e.preventDefault();
        run(async()=>{
            const op=e.target.dataset.op,data=Object.fromEntries(new FormData(e.target));
            if(op==='code'){
                email=data.email;
                await call(op);
                panel.innerHTML=form('verify',field('pin','کد هشت‌رقمی ارسال‌شده به '+esc(email),'','tel',8),'ورود')+btn('login','تغییر ایمیل یا ارسال مجدد');
            }else if(op==='verify'){
                token=(await call(op,data)).token;
                panel.innerHTML=btn('list','درخواست‌های من');await list();
            }else{
                if(data.email)email=data.email;
                const r=await call(op,data);
                if(r.guest){guest=r.guest;sent=r.sent}
                if(op==='new'){project='';offset=0} panel.innerHTML=btn('list','درخواست‌های من');await read(r.id);
            }
        });
    };
    root.onclick=e=>{
        const b=e.target.closest('[data-do]');
        if(!b)return;
        const [action,id]=b.dataset.do.split(':');
        run(async()=>{
            if(action==='dismiss'){set(id,'1');b.parentElement.remove()}
            if(action==='logout'){try{await call('logout')}finally{token='';offset=0;login()}}
            if(action==='start')start();
            if(action==='login'){guest='';login()}
            if(action==='new')create();
            if(action==='read')await read(id);
            if(['list','prev','next'].includes(action)){offset+=action==='list'?0:action==='prev'?-20:20;await list()}
        });
    };
    panel.onchange=e=>{
        if(e.target.name==='product'){
            product=e.target.value;project='';offset=0;feed.innerHTML='';auto.checked=get('auto')==='1';
            if(token||c.nonce)run(async()=>{await list();if(auto.checked)await news()});
        }
        if(e.target.name==='project'){project=e.target.value;offset=0;run(list)}
    };
    $('.ms-refresh').onclick=()=>run(news);
    auto.onchange=()=>{set('auto',auto.checked?'1':'0');if(auto.checked)run(news)};
    if(c.nonce){
        email=c.email;panel.innerHTML=btn('list','درخواست‌های من');
        run(async()=>{await list();if(auto.checked)await news()});
    }else{start();if(auto.checked)run(news)}
});
