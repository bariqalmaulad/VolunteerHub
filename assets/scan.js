// Pemindai QR Code via kamera. Memakai BarcodeDetector bila tersedia, jika tidak memuat jsQR dari CDN.
(function(){
  var btn=document.getElementById('startScan'),box=document.getElementById('scan'),video=document.getElementById('video'),
      msg=document.getElementById('scanmsg'),input=document.getElementById('kode'),form=document.getElementById('ciform');
  var stream=null,running=false;
  function say(t){msg.hidden=false;msg.textContent=t}
  function stop(){running=false;if(stream)stream.getTracks().forEach(function(t){t.stop()});box.style.display='none'}
  function found(text){stop();input.value=text;say('QR terbaca, memproses check-in…');form.submit()}
  function loadJsQR(){return new Promise(function(res,rej){if(window.jsQR)return res();var s=document.createElement('script');
    s.src='https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js';s.onload=res;s.onerror=rej;document.head.appendChild(s)})}
  btn.addEventListener('click',async function(){
    if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){say('Kamera tidak tersedia di browser ini. Gunakan HTTPS/localhost atau masukkan kode manual.');return}
    try{stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'}})}
    catch(e){say('Akses kamera ditolak. Anda dapat memasukkan kode secara manual.');return}
    video.srcObject=stream;await video.play();box.style.display='block';running=true;say('Arahkan kamera ke QR Code kegiatan.');
    var det=null,canvas=document.createElement('canvas'),ctx=canvas.getContext('2d',{willReadFrequently:true});
    if('BarcodeDetector' in window){try{det=new BarcodeDetector({formats:['qr_code']})}catch(e){}}
    if(!det){try{await loadJsQR()}catch(e){stop();say('Pemindai tidak tersedia (tidak ada koneksi ke pustaka QR). Masukkan kode manual.');return}}
    (async function loop(){
      if(!running)return;
      try{
        if(det){var r=await det.detect(video);if(r.length)return found(r[0].rawValue)}
        else if(video.videoWidth){canvas.width=video.videoWidth;canvas.height=video.videoHeight;ctx.drawImage(video,0,0);
          var d=ctx.getImageData(0,0,canvas.width,canvas.height),c=jsQR(d.data,d.width,d.height);if(c&&c.data)return found(c.data)}
      }catch(e){}
      setTimeout(loop,200);
    })();
  });
  window.addEventListener('pagehide',stop);
})();
