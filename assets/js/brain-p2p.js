/* STIMPACK BRAIN shared WebRTC DataChannel transport, protocol v1. */
(function(root){
'use strict';
const sleep=ms=>new Promise(resolve=>setTimeout(resolve,ms));
class BrainP2P extends EventTarget{
 constructor({endpoint='/api/brain/p2p.php',iceServers=[{urls:['stun:stun.l.google.com:19302','stun:stun1.l.google.com:19302','stun:stun.cloudflare.com:3478']}]}={}){
  super();this.endpoint=endpoint;this.iceServers=iceServers;this.room=null;this.csrf=null;this.pc=null;this.channel=null;this.state='idle';this.generation=0;
 }
 emit(type,detail){this.dispatchEvent(new CustomEvent(type,{detail}))}
 diagnostic(message){console.info('[BRAIN P2P]',message);this.emit('diagnostic',message)}
 setState(state){this.state=state;this.emit('state',state)}
 async api(action,body=null,query={}){
  const response=await fetch(this.endpoint+'?'+new URLSearchParams({action,...query}),{credentials:'same-origin',cache:'no-store',...(body?{method:'POST',headers:{'Content-Type':'application/json','X-Brain-CSRF':this.csrf||''},body:JSON.stringify({action,...body})}:{})});
  const d=await response.json();if(!response.ok||!d.ok)throw Error(d.error||'server_error');return d;
 }
 async join(game,mode){
  if(this.state!=='idle'&&this.state!=='closed'&&this.state!=='failed')throw Error('already_active');
  const gen=++this.generation;this.room=null;this.setState('matching');
  const check=()=>{if(gen!==this.generation)throw Error('cancelled')};
  try{
   this.diagnostic('로그인 확인 요청');const session=await this.api('session');check();if(!session.loggedIn)throw Error('login_required');this.csrf=session.csrf;
   this.diagnostic('로그인 확인 완료 · 매칭 요청');const joined=await this.api('join',{game,mode});
   if(gen!==this.generation){await this.api('leave',{id:joined.room.id}).catch(()=>{});throw Error('cancelled')}
   this.room=joined.room;this.diagnostic('매칭 응답: '+this.room.state+' / '+this.room.role);
   const deadline=Date.now()+90000;
   while(this.room.state==='waiting'){
    if(Date.now()>deadline)throw Error('match_timeout');
    await sleep(1500);check();const p=await this.api('poll',null,{id:this.room.id});check();this.room=p.room;
   }
   if(this.room.state!=='matched')throw Error('peer_left');
   this.diagnostic('매칭 성공 · '+this.room.role);this.setState('connecting');this.emit('match',this.room);
   const pc=this.pc=new RTCPeerConnection({iceServers:this.iceServers});
   const channelOpen=new Promise((resolve,reject)=>{
    this.rejectConnect=reject;this.resolveConnect=resolve;
   });
   // Attach a rejection handler immediately; ICE/signaling can still be in progress.
   channelOpen.catch(()=>{});
   const attach=channel=>{
    if(gen!==this.generation){channel.close();return}
    this.channel=channel;channel.binaryType='arraybuffer';
    this.diagnostic('DataChannel 준비: '+channel.readyState);
    channel.onopen=()=>{this.diagnostic('DataChannel 연결 성공');this.resolveConnect?.()};
    channel.onmessage=e=>{if(typeof e.data!=='string'||e.data.length>32768)return;try{const packet=JSON.parse(e.data);if(packet.v===1&&typeof packet.type==='string'&&packet.type.length<=48)this.emit('message',packet)}catch{}};
    channel.onclose=()=>{if(gen===this.generation){if(this.state==='connected'){this.closeLocal();this.setState('closed');this.emit('disconnect','peer_closed')}else this.rejectConnect?.(Error('peer_closed'))}};
    channel.onerror=()=>this.emit('error','channel_error');
   };
   pc.onconnectionstatechange=()=>{if(gen!==this.generation)return;if(pc.connectionState==='failed'){if(this.state==='connected'){this.closeLocal();this.setState('failed');this.emit('disconnect','connection_failed')}else this.rejectConnect?.(Error('connection_failed'))}};
   pc.ondatachannel=e=>attach(e.channel);
   for(const [event,prop] of [['signalingstatechange','signalingState'],['icegatheringstatechange','iceGatheringState'],['connectionstatechange','connectionState']])pc.addEventListener(event,()=>{if(gen===this.generation)this.diagnostic(prop+': '+pc[prop])});
   pc.addEventListener('icecandidateerror',e=>{if(gen===this.generation)this.diagnostic('STUN 오류 '+e.errorCode+' · '+(e.url||'서버 미상'))});
   pc.addEventListener('iceconnectionstatechange',()=>{if(gen===this.generation)this.diagnostic('ICE 연결 상태: '+pc.iceConnectionState)});
   const signalDeadline=Date.now()+100000;
   const waitSignal=async field=>{
    this.diagnostic(field+' 수신 대기');
    while(!this.room[field]){
     check();if(Date.now()>signalDeadline)throw Error('signal_timeout');
     const p=await this.api('poll',null,{id:this.room.id});check();this.room=p.room;if(this.room.state!=='matched')throw Error('peer_left');if(!this.room[field])await sleep(1000);
    }this.diagnostic(field+' 수신 완료');return this.room[field];
   };
   const gather=async description=>{
    this.diagnostic(description.type+' 생성 · ICE 후보 수집 시작');await pc.setLocalDescription(description);check();
    if(pc.iceGatheringState!=='complete')await new Promise((resolve,reject)=>{
     const done=()=>{if(pc.iceGatheringState==='complete'){clearTimeout(timer);pc.removeEventListener('icegatheringstatechange',done);resolve()}};
     const timer=setTimeout(()=>{pc.removeEventListener('icegatheringstatechange',done);resolve()},25000);
     pc.addEventListener('icegatheringstatechange',done);done();
    });
    check();const sdp=pc.localDescription.sdp;
    const types=Array.from(sdp.matchAll(/^a=candidate:.*? typ (\w+)/gm),m=>m[1]);
    this.diagnostic('ICE 후보 '+types.length+'개: '+(types.join(', ')||'없음'));
    if(!types.length)throw Error('ice_no_candidates');
    return sdp;
   };
   if(this.room.role==='host'){
    attach(pc.createDataChannel('brain-v1',{ordered:true}));
    const sdp=await gather(await pc.createOffer());check();this.diagnostic('Offer 서버 전송');await this.api('offer',{id:this.room.id,sdp});check();this.diagnostic('Offer 저장 완료');
    await pc.setRemoteDescription({type:'answer',sdp:await waitSignal('answer')});check();this.diagnostic('Answer 적용 완료');
   }else{
    await pc.setRemoteDescription({type:'offer',sdp:await waitSignal('offer')});check();this.diagnostic('Offer 적용 완료');
    const sdp=await gather(await pc.createAnswer());check();this.diagnostic('Answer 서버 전송');await this.api('answer',{id:this.room.id,sdp});check();this.diagnostic('Answer 저장 완료');
   }
   this.diagnostic('DataChannel 연결 대기');let timer;try{await Promise.race([channelOpen,new Promise((_,reject)=>{timer=setTimeout(()=>reject(Error('connection_timeout')),40000)})])}finally{clearTimeout(timer)}
   check();this.setState('connected');return this.room;
  }catch(err){
   if(gen===this.generation){this.diagnostic('실패: '+err.message);const id=this.room?.id;this.closeLocal();this.setState('failed');if(id)await this.api('leave',{id}).catch(()=>{});this.emit('error',err.message)}
   throw err;
  }
 }
 send(type,payload){
  if(this.state!=='connected'||this.channel?.readyState!=='open')throw Error('not_connected');
  if(typeof type!=='string'||!type.length||type.length>48)throw Error('invalid_type');
  const data=JSON.stringify({v:1,type,payload});if(data.length>32768||this.channel.bufferedAmount>262144)throw Error('buffer_limit');
  this.channel.send(data);
 }
 closeLocal(){++this.generation;this.rejectConnect?.(Error('cancelled'));this.rejectConnect=null;this.resolveConnect=null;this.channel?.close();this.pc?.close();this.channel=null;this.pc=null}
 async leave(){const id=this.room?.id;this.closeLocal();this.room=null;this.setState('closed');if(id)await this.api('leave',{id}).catch(()=>{})}
}
root.BrainP2P=BrainP2P;
})(window);
