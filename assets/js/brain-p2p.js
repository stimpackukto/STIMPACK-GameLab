/* STIMPACK BRAIN shared WebRTC DataChannel transport, protocol v1. */
(function(root){
'use strict';
const sleep=ms=>new Promise(resolve=>setTimeout(resolve,ms));
class BrainP2P extends EventTarget{
 constructor({endpoint='/api/brain/p2p.php',iceServers=[{urls:['stun:stun.l.google.com:19302','stun:stun1.l.google.com:19302','stun:stun.cloudflare.com:3478']}]}={}){
  super();this.endpoint=endpoint;this.iceServers=iceServers;this.room=null;this.csrf=null;this.pc=null;this.channel=null;this.state='idle';this.generation=0;
 }
 emit(type,detail){this.dispatchEvent(new CustomEvent(type,{detail}))}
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
   const session=await this.api('session');check();if(!session.loggedIn)throw Error('login_required');this.csrf=session.csrf;
   const joined=await this.api('join',{game,mode});
   if(gen!==this.generation){await this.api('leave',{id:joined.room.id}).catch(()=>{});throw Error('cancelled')}
   this.room=joined.room;
   const deadline=Date.now()+90000;
   while(this.room.state==='waiting'){
    if(Date.now()>deadline)throw Error('match_timeout');
    await sleep(1500);check();const p=await this.api('poll',null,{id:this.room.id});check();this.room=p.room;
   }
   if(this.room.state!=='matched')throw Error('peer_left');
   this.setState('connecting');this.emit('match',this.room);
   const pc=this.pc=new RTCPeerConnection({iceServers:this.iceServers});
   const channelOpen=new Promise((resolve,reject)=>{
    this.rejectConnect=reject;this.resolveConnect=resolve;
   });
   // Attach a rejection handler immediately; ICE/signaling can still be in progress.
   channelOpen.catch(()=>{});
   const attach=channel=>{
    if(gen!==this.generation){channel.close();return}
    this.channel=channel;channel.binaryType='arraybuffer';
    channel.onopen=()=>this.resolveConnect?.();
    channel.onmessage=e=>{if(typeof e.data!=='string'||e.data.length>32768)return;try{const packet=JSON.parse(e.data);if(packet.v===1&&typeof packet.type==='string'&&packet.type.length<=48)this.emit('message',packet)}catch{}};
    channel.onclose=()=>{if(gen===this.generation){if(this.state==='connected'){this.closeLocal();this.setState('closed');this.emit('disconnect','peer_closed')}else this.rejectConnect?.(Error('peer_closed'))}};
    channel.onerror=()=>this.emit('error','channel_error');
   };
   pc.onconnectionstatechange=()=>{if(gen!==this.generation)return;if(pc.connectionState==='failed'){if(this.state==='connected'){this.closeLocal();this.setState('failed');this.emit('disconnect','connection_failed')}else this.rejectConnect?.(Error('connection_failed'))}};
   pc.ondatachannel=e=>attach(e.channel);
   pc.addEventListener('icecandidateerror',e=>console.warn('[BRAIN P2P] ICE server error',e.url,e.errorCode,e.errorText));
   pc.addEventListener('iceconnectionstatechange',()=>console.info('[BRAIN P2P] ICE state',pc.iceConnectionState));
   const signalDeadline=Date.now()+100000;
   const waitSignal=async field=>{
    while(!this.room[field]){
     check();if(Date.now()>signalDeadline)throw Error('signal_timeout');
     const p=await this.api('poll',null,{id:this.room.id});check();this.room=p.room;if(this.room.state!=='matched')throw Error('peer_left');if(!this.room[field])await sleep(1000);
    }return this.room[field];
   };
   const gather=async description=>{
    await pc.setLocalDescription(description);check();
    if(pc.iceGatheringState!=='complete')await new Promise((resolve,reject)=>{
     const done=()=>{if(pc.iceGatheringState==='complete'){clearTimeout(timer);pc.removeEventListener('icegatheringstatechange',done);resolve()}};
     const timer=setTimeout(()=>{pc.removeEventListener('icegatheringstatechange',done);resolve()},25000);
     pc.addEventListener('icegatheringstatechange',done);done();
    });
    check();const sdp=pc.localDescription.sdp;
    const types=Array.from(sdp.matchAll(/^a=candidate:.*? typ (\w+)/gm),m=>m[1]);
    console.info('[BRAIN P2P] local ICE candidates',types);
    if(!types.length)throw Error('ice_no_candidates');
    return sdp;
   };
   if(this.room.role==='host'){
    attach(pc.createDataChannel('brain-v1',{ordered:true}));
    const sdp=await gather(await pc.createOffer());check();await this.api('offer',{id:this.room.id,sdp});check();
    await pc.setRemoteDescription({type:'answer',sdp:await waitSignal('answer')});
   }else{
    await pc.setRemoteDescription({type:'offer',sdp:await waitSignal('offer')});check();
    const sdp=await gather(await pc.createAnswer());check();await this.api('answer',{id:this.room.id,sdp});check();
   }
   let timer;try{await Promise.race([channelOpen,new Promise((_,reject)=>{timer=setTimeout(()=>reject(Error('connection_timeout')),40000)})])}finally{clearTimeout(timer)}
   check();this.setState('connected');return this.room;
  }catch(err){
   if(gen===this.generation){const id=this.room?.id;this.closeLocal();this.setState('failed');if(id)await this.api('leave',{id}).catch(()=>{});this.emit('error',err.message)}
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
