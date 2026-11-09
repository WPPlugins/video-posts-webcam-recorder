/* Per-instance creator review; no global recorder callbacks or automatic retries. */
(function () {
	'use strict';
	var defaults = {addStep:'Add media',reviewMedia:'Review media',reviewStep:'Review',saveStep:'Save',storage:'File storage',standard:'Standard storage',private:'Private originals',privateNotice:'New video and audio originals stay outside the web root. Playback uses the destination’s current access checks; public samples require separate approval.',standardNotice:'Standard storage can expose an original file by its URL. Paid access on the item page does not make that URL private.',privateUnavailable:'Private originals are not available for this content type or hosting setup. Choose standard storage explicitly or ask an administrator to review private storage.',needsProcessing:'The original is saved. Playback needs processing before publication; open the destination editor for review.',titleRequired:'Enter a title before saving this media.',upload:'Upload',file:'Choose media',uploadReview:'Upload for review',title:'Title',description:'Description',destination:'Destination',save:'Save draft',directSave:'Save and publish when permitted',check:'Check the saved item',newItem:'Add another item',waiting:'Working…',accepted:'Media retained. Review and save.',failed:'This action needs review. Check Media Library or the saved item before sending another copy.',changed:'Settings changed. Review and save again.',locked:'The first destination and review mode are retained.',edit:'Open destination editor',view:'Preview item',published:'Published item',draft:'Draft saved for review',missing:'Choose media first.',format:'Use a permitted file within the upload limit.',empty:'No destination is available.',reviewNotice:'Review mode: accept media, then choose Save draft.',directNotice:'Direct mode: accepting a recording saves and may publish it when permitted.',video:'Record video',audio:'Record audio',photo:'Webcam photo',screenshot:'Screenshot',screen:'Record screen','screen-microphone':'Record screen with microphone'};
	function mount(root) {
		if (root.dataset.creatorMounted) return;
		var config;
		try { config = JSON.parse(root.dataset.creatorMedia); } catch (error) { return; }
		if (!Array.isArray(config.providers) || !config.providers.length) return;
		root.dataset.creatorMounted = '1';
		var labels = Object.assign({}, defaults, config.labels || {}), app = root.querySelector('.vwcm-app');
		var state = {id:0,kind:'',busy:false,prepared:false,attempted:false,closed:false,epoch:0,mode:'upload',capture:null,controller:null};
		function node(tag, text, parent, attrs) {
			var el = document.createElement(tag);
			if (text) el.textContent = text;
			Object.keys(attrs || {}).forEach(function (key) { el.setAttribute(key, attrs[key]); });
			if (parent) parent.appendChild(el);
			return el;
		}
		function button(text, parent, handler) {
			var el = node('button', text, parent, {type:'button',class:'ui small button'}); el.addEventListener('click',handler); return el;
		}
		var jobSection=node('details','',app,{class:'ui segment vwcm-jobs'});node('summary',labels.jobsTitle||'Preparation',jobSection);node('p',labels.jobWaiting||'You can leave this page and return to the preparation list.',jobSection);var jobRows=new Map(),polls=0,pollTimer=null;
        function drawJob(job){
            if(!job||!Number.isSafeInteger(job.id)||job.id<1||['queued','processing','complete','failed','retained'].indexOf(job.state)<0)return;
            var row=jobRows.get(job.id);if(!row){row={el:node('div','',jobSection,{class:'ui segment','data-job-id':String(job.id)})};jobRows.set(job.id,row);}row.job=job;row.el.replaceChildren();node('h4',typeof job.title==='string'?job.title:'',row.el);
            node('p',job.state==='retained'?(labels.jobRetained||'Workflow details minimized; originals and saved items are retained.'):job.state==='failed'?(labels.jobFailed||'Preparation needs attention. Your original is retained privately.'):(job.state==='complete'?(labels.jobReady||'Ready for review'):(job.state==='processing'?(labels.jobProcessing||'Preparing'):(labels.jobQueued||'Waiting for preparation'))),row.el);
            var checkJob=button(labels.jobCheck||'Check preparation',row.el,async function(){checkJob.disabled=true;try{var r=await request(config.job,{job_id:job.id});if(!state.closed)drawJob(r.job);}catch(e){node('p',labels.failed,row.el);}finally{checkJob.disabled=false;}});
            if(job.state==='failed'&&job.retryable){var retry=button(labels.jobRetry||'Retry preparation',row.el,async function(){retry.disabled=true;try{var r=await request(config.jobRetry,{job_id:job.id,revision:job.revision});if(!state.closed){drawJob(r.job);polls=0;pollJobs();}}catch(e){node('p',labels.failed,row.el);}finally{retry.disabled=false;}});}
            if(job.item_url){try{var item=new URL(job.item_url,location.href);if(item.origin===location.origin)node('a',labels.edit,row.el,{href:item.href,class:'ui tiny button'});}catch(e){}}
            var r=job.response&&job.response.result;if(r&&Number.isSafeInteger(r.post_id)){node('p',r.status==='publish'?labels.published:labels.draft,row.el);[['edit_url',labels.edit],['view_url',labels.view]].forEach(function(pair){try{var u=new URL(r[pair[0]],location.href);if(r[pair[0]]&&u.origin===location.origin)node('a',pair[1],row.el,{href:u.href,class:'ui tiny button'});}catch(e){}});}
        }
        function pollJobs(){if(pollTimer||state.closed||polls>=60)return;var pending=Array.from(jobRows.values()).filter(function(row){return ['queued','processing'].indexOf(row.job.state)>=0;});if(!pending.length)return;pollTimer=setTimeout(async function(){pollTimer=null;polls++;for(var row of pending){if(state.closed)return;try{var r=await request(config.job,{job_id:row.job.id});if(!state.closed)drawJob(r.job);}catch(e){/* The manual status control remains available. */}}pollJobs();},5000);}
        (config.jobs||[]).forEach(drawJob);pollJobs();
        var steps=node('div','',app,{class:'ui mini ordered steps vwcm-steps'});[labels.addStep||'Add media',labels.reviewStep||'Review',labels.saveStep||'Save'].forEach(function(text){var step=node('div','',steps,{class:'step'});var content=node('div','',step,{class:'content'});node('div',text,content,{class:'title'});});
		var tabs = node('div','',app,{class:'ui small buttons vwcm-modes','aria-label':labels.upload});
		var fields = node('div','',app,{class:'vwcm-fields'});
		var titleWrap = node('label',labels.title,fields), title = node('input','',titleWrap,{type:'text',maxlength:'200'});
		var descWrap = node('label',labels.description,fields), description = node('textarea','',descWrap,{maxlength:'4000',rows:'3'});
		var providerWrap = node('label',labels.destination,fields), select = node('select','',providerWrap,{class:'ui fluid dropdown'});
		var storageWrap=node('label',labels.storage||'File storage',fields),storage=node('select','',storageWrap,{class:'ui fluid dropdown'});node('option',labels.standard||'Standard storage',storage,{value:'standard'});var privateOption=node('option',labels.private||'Private originals',storage,{value:'private'});storage.value=config.privateReady?'private':'standard';var storageNotice=node('p','',fields,{class:'vwcm-storage-notice'});
		var notice = node('p','',app,{class:'vwcm-notice'});
		var uploadPanel = node('div','',app,{class:'vwcm-upload'});
		var fileWrap = node('label',labels.file,uploadPanel), file = node('input','',fileWrap,{type:'file',accept:'.webm,.mp4,.m4a,.ogg,.ogv,.opus,.mp3,.wav,.flac,.jpg,.jpeg,.png,.webp,.avif'});
		var uploadButton = button(labels.uploadReview,uploadPanel,upload);
		var capturePanel = node('div','',app,{class:'vwcm-capture'}); capturePanel.hidden = true;
		var preview=node('section','',app,{class:'vwcm-preview',hidden:'hidden'});
		var readinessPanel=node('section','',app,{class:'ui tiny message vwcm-readiness'});var readinessHeading=node('h4','',readinessPanel);node('i','',readinessHeading,{class:'tasks icon','aria-hidden':'true'});node('span',labels.beforeSaving||'Before saving',readinessHeading);var requirements=node('p','',readinessPanel), toolsNotice=node('p','',readinessPanel), setupLink=node('a',labels.destinationSettings||'Review destination settings',readinessPanel,{class:'ui tiny button'});
		var actions = node('div','',app,{class:'vwcm-actions'}), save = button(labels.save,actions,function(){ saveItem(false); });
		var preflightButton=button(labels.checkDestination||'Check destination',actions,checkDestination);
		var readinessIcon=document.createElement('i');readinessIcon.className='check circle icon';readinessIcon.setAttribute('aria-hidden','true');preflightButton.prepend(readinessIcon);
		var check = button(labels.check,actions,function(){ saveItem(true); }); check.hidden = true;
		var reset = button(labels.newItem,actions,function(){ resetItem(); }); reset.hidden = true;
		var status = node('p','',app,{role:'status','aria-live':'polite',class:'vwcm-status'}), results = node('div','',app,{class:'vwcm-result'});
		var modeButtons = [];
		function kindFor(mode) { return mode === 'audio' ? 'audio' : (mode === 'photo' || mode === 'screenshot' ? 'image' : 'video'); }
		function provider() { return config.providers.find(function(p){return p.id === select.value;}); }
		function updateProviders(kind) {
			var previous = select.value; select.replaceChildren();
			config.providers.filter(function(p){return !kind || p.kind === kind;}).forEach(function(p){node('option',p.label,select,{value:p.id});});
			if (Array.from(select.options).some(function(p){return p.value === previous;})) select.value = previous;
			update();
		}
		function update() {
			var p = provider();
			privateOption.disabled=!p||p.private_origin!==true;storage.disabled=state.busy||!!state.id;var blocked=storage.value==='private'&&(!p||p.private_origin!==true);storageNotice.textContent=blocked?labels.privateUnavailable:(storage.value==='private'?labels.privateNotice:labels.standardNotice);
			Array.from(steps.children).forEach(function(step,i){step.classList.toggle('active',i===(state.attempted?2:(state.id?1:0)));step.classList.toggle('completed',i<(state.attempted?2:(state.id?1:0)));});
			notice.textContent = p && p.publish_mode === 'direct' ? labels.directNotice : labels.reviewNotice;
            requirements.textContent=p&&p.requirements?p.requirements:(labels.destinationHint||'The destination checks its current requirements when you save.');
            toolsNotice.textContent=storage.value==='private'&&config.privateToolsReady===false?(labels.privateToolsMissing||'Private preparation needs configured storage and hosting media tools.'):'';
            setupLink.hidden=true;try{var setup=new URL(p&&p.setup_url||'',location.href);if(p&&p.setup_url&&setup.origin===location.origin){setupLink.href=setup.href;setupLink.hidden=false;}}catch(error){}
            preflightButton.disabled=state.busy||!state.id||!p;preflightButton.hidden=state.attempted;
			save.textContent = p && p.publish_mode === 'direct' ? labels.directSave : labels.save;
			save.disabled = state.busy || !state.id || !p || state.attempted;
			check.disabled = state.busy; select.disabled = state.busy || state.prepared || !!state.id && storage.value==='private'; title.disabled = state.busy || state.prepared; description.disabled = state.busy || state.prepared;
			uploadButton.disabled = state.busy || !!state.id || blocked; file.disabled = state.busy || !!state.id;
			modeButtons.forEach(function(b){b.disabled=state.busy || !!state.id;});
		}
		function message(text) { status.textContent = text; }
		async function request(url, data) {
			var options = {method:'POST',credentials:'same-origin',headers:{'X-WP-Nonce':config.nonce}};
			if (data instanceof FormData) options.body=data;
			else { options.headers['Content-Type']='application/json'; options.body=JSON.stringify(data); }
			var response = await fetch(url,options), value = await response.json();
			if (!response.ok || !value || typeof value !== 'object') {var failure=new Error(value&&typeof value.message==='string'&&value.message.length<=1000?value.message:labels.failed);failure.noAttempt=!!(value&&value.code==='vw_creator_destination_not_ready'&&value.data&&value.data.retryable===true);if(failure.noAttempt)failure.advice=value.data;throw failure;}
			return value;
		}
        function updateAdvice(data) { var p=provider();if(p&&data&&typeof data.requirements==='string'&&data.requirements.length<=1000)p.requirements=data.requirements;if(data&&typeof data.privateToolsReady==='boolean')config.privateToolsReady=data.privateToolsReady; }
		function payload() {return {attachment_id:state.id,provider:select.value,title:title.value,description:description.value};}
		function accept(id, kind, confirmedStorage, previewUrl, confirmedProvider) {
			if(storage.value==='private'&&confirmedStorage!=='private')throw new Error(labels.failed);
			if (!Number.isSafeInteger(id) || id <= 0 || ['video','audio','image'].indexOf(kind) < 0) throw new Error(labels.failed);
			state.id=id; state.kind=kind; preview.replaceChildren();preview.hidden=true;try{var u=new URL(previewUrl,location.href);if(['audio','video'].indexOf(kind)>=0&&previewUrl&&u.origin===location.origin){node('h3',labels.reviewMedia,preview);node(kind,'',preview,{src:u.href,controls:'controls',preload:'metadata','aria-label':labels.reviewMedia});preview.hidden=false;}}catch(error){}updateProviders(kind);if(confirmedProvider&&config.providers.some(function(p){return p.id===confirmedProvider&&p.kind===kind;}))select.value=confirmedProvider;reset.hidden=false; message(provider()?labels.accepted:labels.empty); update();
		}
		async function upload() {
			if(state.busy || state.id) return;
			var chosen=file.files && file.files[0];
			if(!chosen || chosen.size<1 || chosen.size>config.maxBytes) {message(labels.format);return;}
			state.busy=true; var epoch=state.epoch; update(); message(labels.waiting);
			try {
				var data=new FormData(); data.append('media',chosen);data.append('storage',storage.value);data.append('private_provider',select.value);
				var response=await request(config.upload,data);
				if(state.closed || epoch!==state.epoch) return;
				accept(response.attachment_id,response.kind,response.storage||'standard',response.preview_url||(response.metadata||{}).previewUrl,response.provider);
			} catch(error) {if(!state.closed && epoch===state.epoch) message(error&&typeof error.message==='string'?error.message:labels.failed);}
			finally {if(epoch===state.epoch){state.busy=false;update();}}
		}
		function resultLink(url, label) {
			try {var parsed = new URL(url,window.location.href); if(['https:','http:'].indexOf(parsed.protocol)<0 || parsed.username || parsed.password) return;
				node('a',label,results,{href:parsed.href,class:'ui small button'});
			} catch(error) { /* Missing native URL stays absent. */ }
		}
		function showResult(response) {
            if(response.job){jobSection.open=true;drawJob(response.job);polls=0;pollJobs();message(labels.jobWaiting||'Saved for background preparation.');return;}
			results.replaceChildren(); message(typeof response.message==='string'?response.message:labels.failed);
			var r=response.result;
			if(r && Number.isSafeInteger(r.post_id)) {
				node('p',r.status==='publish'?labels.published:labels.draft,results);node('p',r.storage==='private'?(labels.private||'Private originals'):(labels.standard||'Standard storage'),results);if(r.ready===false)node('p',labels.needsProcessing,results);
				if(r.edit_url) resultLink(r.edit_url,labels.edit);
				if(r.view_url) resultLink(r.view_url,labels.view);
			}
		}
        async function checkDestination() {
            if(state.busy||!state.id||!provider())return;
            if(!title.value.trim()){title.setCustomValidity(labels.titleRequired);title.reportValidity();return;}title.setCustomValidity('');
            state.busy=true;var epoch=state.epoch;update();message(labels.waiting);
            try{var result=await request(config.readiness,payload());if(!state.closed&&epoch===state.epoch){updateAdvice(result);message(result.message||labels.failed);}}
            catch(error){if(!state.closed&&epoch===state.epoch){updateAdvice(error.advice);message(error.message||labels.failed);}}
            finally{if(epoch===state.epoch){state.busy=false;update();}}
        }
		async function saveItem(recheck, auto) {
			if(!title.value.trim()){title.setCustomValidity(labels.titleRequired);title.reportValidity();title.focus();return;}title.setCustomValidity('');
			if(state.busy || !state.id || !provider()) {if(!state.id) message(labels.missing);return;}
			if(recheck && !state.attempted) return;
			state.busy=true; var epoch=state.epoch, expectedMode=provider().publish_mode; update(); message(labels.waiting);
			try {
				if(!state.prepared) {
					var prepared=await request(config.prepare,payload());
					if(state.closed || epoch!==state.epoch) return;
					if(prepared.attachment_id!==state.id || prepared.provider!==select.value || ['review','direct'].indexOf(prepared.publish_mode)<0) throw new Error(labels.failed);
					state.prepared=true; updateAdvice(prepared);title.value=prepared.title; description.value=prepared.description;
					provider().publish_mode=prepared.publish_mode; update();
					if(prepared.publish_mode!==expectedMode || auto && prepared.publish_mode!=='direct') {message(labels.changed);return;}
					if(prepared.claimed && auto) {message(labels.locked);return;}
				}
				state.attempted=true; check.hidden=false;
				var response=await request(config.finalize,payload());
				if(state.closed || epoch!==state.epoch) return;
				showResult(response);
			} catch(error) {if(!state.closed && epoch===state.epoch) {if(error.noAttempt===true){state.attempted=false;check.hidden=true;updateAdvice(error.advice);}message(error&&typeof error.message==='string'?error.message:labels.failed);}}
			finally {if(epoch===state.epoch){state.busy=false;update();}}
		}
		function destroyCapture() {if(state.controller && typeof state.controller.destroy==='function') state.controller.destroy(); state.controller=null;capturePanel.replaceChildren();}
		function chooseMode(mode) {
			if(state.busy || state.id) return;
			state.epoch++; destroyCapture(); state.mode=mode; uploadPanel.hidden=mode!=='upload'; capturePanel.hidden=mode==='upload';
			updateProviders(mode==='upload'?'':kindFor(mode)); message('');
			if(mode==='upload' || !window.VideoWhisperRecorder) return;
			if(storage.value==='private'&&(!provider()||provider().private_origin!==true)){message(labels.privateUnavailable);return;}
			var p=provider(), snapshot={provider:p && p.id,mode:p && p.publish_mode,kind:kindFor(mode)}, epoch=state.epoch;
			var target=node('div','',capturePanel,{id:'vwcm-capture-'+Math.random().toString(36).slice(2)});
			state.controller=window.VideoWhisperRecorder.mount({target:'#'+target.id,mode:mode,renderMode:'button',limits:{maxBytes:config.maxBytes},ui:{launchLabel:labels[mode],skipPreparation:config.directPreview===true},upload:{enabled:true,endpoint:config.capture,fieldName:'media',csrfToken:config.nonce,headers:{'X-WP-Nonce':config.nonce},metadata:{creatorWorkflow:'1',creatorNonce:config.captureNonce,storage:storage.value,provider:select.value}},completion:{mode:'close-and-return'},callbacks:{onSaved:function(value){
				if(state.closed || epoch!==state.epoch || state.id) return;
				try {
					var meta=value && value.metadata || {}, selected=select.value;
					accept(Number(meta.attachmentId || value.uploadId),meta.creatorKind,meta.creatorStorage||'standard',meta.previewUrl);
					if(title.value.trim()&&snapshot.mode==='direct' && snapshot.provider===selected && snapshot.provider===select.value && snapshot.kind===state.kind && provider().publish_mode==='direct') saveItem(false,true);
				} catch(error) {message(error&&typeof error.message==='string'?error.message:labels.failed);}
			}}});
		}
		function resetItem() {
			if(state.busy) return;
			state.epoch++;destroyCapture();state.id=0;state.kind='';state.prepared=false;state.attempted=false;
			preview.querySelectorAll('audio,video').forEach(function(m){m.pause();m.removeAttribute('src');m.load();});preview.replaceChildren();preview.hidden=true;title.value='';description.value='';file.value='';results.replaceChildren();check.hidden=true;reset.hidden=true;chooseMode('upload');update();
		}
		function iconButton(el,icon){var i=document.createElement('i');i.className=icon+' icon';i.setAttribute('aria-hidden','true');el.prepend(i);return el;}
		modeButtons.push(iconButton(button(labels.upload,tabs,function(){chooseMode('upload');}),'upload'));
		(config.modes || []).forEach(function(mode){if(config.providers.some(function(p){return p.kind===kindFor(mode);})) modeButtons.push(iconButton(button(labels[mode] || labels.video,tabs,function(){chooseMode(mode);}),({video:'video',audio:'microphone',photo:'camera',screenshot:'desktop',screen:'desktop','screen-microphone':'desktop'})[mode]||'circle'));});
		file.addEventListener('change',function(){if(state.id||state.busy)return;var f=file.files&&file.files[0],type=f&&f.type||'',kind=type.indexOf('audio/')===0?'audio':(type.indexOf('video/')===0?'video':(type.indexOf('image/')===0?'image':''));updateProviders('');if(kind){var candidate=config.providers.find(function(p){return p.kind===kind;});if(candidate)select.value=candidate.id;}update();});
		title.addEventListener('input',function(){title.setCustomValidity('');});
		storage.addEventListener('change',function(){update();if(state.mode!=='upload'&&!state.id)chooseMode(state.mode);});
		select.addEventListener('change',function(){update();if(state.mode!=='upload' && !state.id) chooseMode(state.mode);});
		window.addEventListener('pagehide',function(){state.closed=true;state.epoch++;if(pollTimer)clearTimeout(pollTimer);destroyCapture();},{once:true});
		app.appendChild(jobSection);updateProviders('');update();
	}
	function start(){document.querySelectorAll('[data-creator-media]').forEach(mount);}
	if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',start); else start();
})();
