/* Per-instance creator review; no global recorder callbacks or automatic retries. */
(function () {
	'use strict';
	var defaults = {upload:'Upload',file:'Choose media',uploadReview:'Upload for review',title:'Title',description:'Description',destination:'Destination',save:'Save draft',directSave:'Save and publish when permitted',check:'Check the saved item',newItem:'Add another item',waiting:'Working…',accepted:'Media retained. Review and save.',failed:'This action needs review. Check Media Library or the saved item before sending another copy.',changed:'Settings changed. Review and save again.',locked:'The first destination and review mode are retained.',edit:'Open destination editor',view:'Preview item',published:'Published item',draft:'Draft saved for review',missing:'Choose media first.',format:'Use a permitted file within the upload limit.',empty:'No destination is available.',reviewNotice:'Review mode: accept media, then choose Save draft.',directNotice:'Direct mode: accepting a recording saves and may publish it when permitted.',video:'Record video',audio:'Record audio',photo:'Webcam photo',screenshot:'Screenshot',screen:'Record screen','screen-microphone':'Record screen with microphone'};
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
		var tabs = node('div','',app,{class:'ui small buttons vwcm-modes','aria-label':labels.upload});
		var fields = node('div','',app,{class:'vwcm-fields'});
		var titleWrap = node('label',labels.title,fields), title = node('input','',titleWrap,{type:'text',maxlength:'200'});
		var descWrap = node('label',labels.description,fields), description = node('textarea','',descWrap,{maxlength:'4000',rows:'3'});
		var providerWrap = node('label',labels.destination,fields), select = node('select','',providerWrap);
		var notice = node('p','',app,{class:'vwcm-notice'});
		var uploadPanel = node('div','',app,{class:'vwcm-upload'});
		var fileWrap = node('label',labels.file,uploadPanel), file = node('input','',fileWrap,{type:'file',accept:'.webm,.mp4,.m4a,.ogg,.ogv,.opus,.mp3,.wav,.flac,.jpg,.jpeg,.png,.webp,.avif'});
		var uploadButton = button(labels.uploadReview,uploadPanel,upload);
		var capturePanel = node('div','',app,{class:'vwcm-capture'}); capturePanel.hidden = true;
		var actions = node('div','',app,{class:'vwcm-actions'}), save = button(labels.save,actions,function(){ saveItem(false); });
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
			notice.textContent = p && p.publish_mode === 'direct' ? labels.directNotice : labels.reviewNotice;
			save.textContent = p && p.publish_mode === 'direct' ? labels.directSave : labels.save;
			save.disabled = state.busy || !state.id || !p || state.attempted;
			check.disabled = state.busy; select.disabled = state.busy || state.prepared; title.disabled = state.busy || state.prepared; description.disabled = state.busy || state.prepared;
			uploadButton.disabled = state.busy || !!state.id; file.disabled = state.busy || !!state.id;
			modeButtons.forEach(function(b){b.disabled=state.busy || !!state.id;});
		}
		function message(text) { status.textContent = text; }
		async function request(url, data) {
			var options = {method:'POST',credentials:'same-origin',headers:{'X-WP-Nonce':config.nonce}};
			if (data instanceof FormData) options.body=data;
			else { options.headers['Content-Type']='application/json'; options.body=JSON.stringify(data); }
			var response = await fetch(url,options), value = await response.json();
			if (!response.ok || !value || typeof value !== 'object') throw new Error(labels.failed);
			return value;
		}
		function payload() {return {attachment_id:state.id,provider:select.value,title:title.value,description:description.value};}
		function accept(id, kind) {
			if (!Number.isSafeInteger(id) || id <= 0 || ['video','audio','image'].indexOf(kind) < 0) throw new Error(labels.failed);
			state.id=id; state.kind=kind; updateProviders(kind); reset.hidden=false; message(provider()?labels.accepted:labels.empty); update();
		}
		async function upload() {
			if(state.busy || state.id) return;
			var chosen=file.files && file.files[0];
			if(!chosen || chosen.size<1 || chosen.size>config.maxBytes) {message(labels.format);return;}
			state.busy=true; var epoch=state.epoch; update(); message(labels.waiting);
			try {
				var data=new FormData(); data.append('media',chosen);
				var response=await request(config.upload,data);
				if(state.closed || epoch!==state.epoch) return;
				accept(response.attachment_id,response.kind);
			} catch(error) {if(!state.closed && epoch===state.epoch) message(labels.failed);}
			finally {if(epoch===state.epoch){state.busy=false;update();}}
		}
		function resultLink(url, label) {
			try {var parsed = new URL(url,window.location.href); if(['https:','http:'].indexOf(parsed.protocol)<0 || parsed.username || parsed.password) return;
				node('a',label,results,{href:parsed.href,class:'ui small button'});
			} catch(error) { /* Missing native URL stays absent. */ }
		}
		function showResult(response) {
			results.replaceChildren(); message(typeof response.message==='string'?response.message:labels.failed);
			var r=response.result;
			if(r && Number.isSafeInteger(r.post_id)) {
				node('p',r.status==='publish'?labels.published:labels.draft,results);
				if(r.edit_url) resultLink(r.edit_url,labels.edit);
				if(r.view_url) resultLink(r.view_url,labels.view);
			}
		}
		async function saveItem(recheck, auto) {
			if(state.busy || !state.id || !provider()) {if(!state.id) message(labels.missing);return;}
			if(recheck && !state.attempted) return;
			state.busy=true; var epoch=state.epoch, expectedMode=provider().publish_mode; update(); message(labels.waiting);
			try {
				if(!state.prepared) {
					var prepared=await request(config.prepare,payload());
					if(state.closed || epoch!==state.epoch) return;
					if(prepared.attachment_id!==state.id || prepared.provider!==select.value || ['review','direct'].indexOf(prepared.publish_mode)<0) throw new Error(labels.failed);
					state.prepared=true; title.value=prepared.title; description.value=prepared.description;
					provider().publish_mode=prepared.publish_mode; update();
					if(prepared.publish_mode!==expectedMode || auto && prepared.publish_mode!=='direct') {message(labels.changed);return;}
					if(prepared.claimed && auto) {message(labels.locked);return;}
				}
				state.attempted=true; check.hidden=false;
				var response=await request(config.finalize,payload());
				if(state.closed || epoch!==state.epoch) return;
				showResult(response);
			} catch(error) {if(!state.closed && epoch===state.epoch) message(labels.failed);}
			finally {if(epoch===state.epoch){state.busy=false;update();}}
		}
		function destroyCapture() {if(state.controller && typeof state.controller.destroy==='function') state.controller.destroy(); state.controller=null;capturePanel.replaceChildren();}
		function chooseMode(mode) {
			if(state.busy || state.id) return;
			state.epoch++; destroyCapture(); state.mode=mode; uploadPanel.hidden=mode!=='upload'; capturePanel.hidden=mode==='upload';
			updateProviders(mode==='upload'?'':kindFor(mode)); message('');
			if(mode==='upload' || !window.VideoWhisperRecorder) return;
			var p=provider(), snapshot={provider:p && p.id,mode:p && p.publish_mode,kind:kindFor(mode)}, epoch=state.epoch;
			var target=node('div','',capturePanel,{id:'vwcm-capture-'+Math.random().toString(36).slice(2)});
			state.controller=window.VideoWhisperRecorder.mount({target:'#'+target.id,mode:mode,renderMode:'button',limits:{maxBytes:config.maxBytes},ui:{launchLabel:labels[mode],skipPreparation:config.directPreview===true},upload:{enabled:true,endpoint:config.capture,fieldName:'media',csrfToken:config.nonce,headers:{'X-WP-Nonce':config.nonce},metadata:{creatorWorkflow:'1',creatorNonce:config.captureNonce}},completion:{mode:'close-and-return'},callbacks:{onSaved:function(value){
				if(state.closed || epoch!==state.epoch || state.id) return;
				try {
					var meta=value && value.metadata || {}, selected=select.value;
					accept(Number(meta.attachmentId || value.uploadId),meta.creatorKind);
					if(snapshot.mode==='direct' && snapshot.provider===selected && snapshot.provider===select.value && snapshot.kind===state.kind && provider().publish_mode==='direct') saveItem(false,true);
				} catch(error) {message(labels.failed);}
			}}});
		}
		function resetItem() {
			if(state.busy) return;
			state.epoch++;destroyCapture();state.id=0;state.kind='';state.prepared=false;state.attempted=false;
			title.value='';description.value='';file.value='';results.replaceChildren();check.hidden=true;reset.hidden=true;chooseMode('upload');update();
		}
		modeButtons.push(button(labels.upload,tabs,function(){chooseMode('upload');}));
		(config.modes || []).forEach(function(mode){if(config.providers.some(function(p){return p.kind===kindFor(mode);})) modeButtons.push(button(labels[mode] || labels.video,tabs,function(){chooseMode(mode);}));});
		select.addEventListener('change',function(){update();if(state.mode!=='upload' && !state.id) chooseMode(state.mode);});
		window.addEventListener('pagehide',function(){state.closed=true;state.epoch++;destroyCapture();},{once:true});
		updateProviders('');update();
	}
	function start(){document.querySelectorAll('[data-creator-media]').forEach(mount);}
	if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',start); else start();
})();
