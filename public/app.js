const artifact=document.querySelector("#artifact"),browse=document.querySelector("#browse"),drop=document.querySelector("#drop"),metadata=document.querySelector("#metadata"),result=document.querySelector("#result"),fileName=document.querySelector("#fileName");
const clock=document.querySelector("#clock");
const updateClock=()=>{clock.textContent=new Date().toLocaleTimeString();};
updateClock();setInterval(updateClock,1000);
browse.onclick=()=>artifact.click();
artifact.addEventListener("change",()=>{const f=artifact.files[0];fileName.textContent=f?`${f.name} // ${(f.size/1024).toFixed(1)} KB`:"NO ARTIFACT SELECTED";});
["dragenter","dragover"].forEach(e=>drop.addEventListener(e,x=>{x.preventDefault();drop.classList.add("active")}));
["dragleave","drop"].forEach(e=>drop.addEventListener(e,x=>{x.preventDefault();drop.classList.remove("active")}));
drop.addEventListener("drop",e=>{const f=e.dataTransfer.files[0];if(f){const dt=new DataTransfer();dt.items.add(f);artifact.files=dt.files;artifact.dispatchEvent(new Event("change"));}});
document.querySelector("#submit").onclick=async()=>{
 const f=artifact.files[0];if(!f){result.textContent="NO ARTIFACT SELECTED";return}
 if(!metadata.value.trim()){result.textContent="METADATA ENVELOPE REQUIRED";return}
 const body=new FormData();body.append("artifact",f);body.append("metadata",metadata.value.trim());
 result.textContent="UPLOADING ARTIFACT...\nWAITING FOR ARCHIVE INSPECTOR";
 try{const r=await fetch("/?action=ingest",{method:"POST",body});const d=await r.json();result.textContent=JSON.stringify(d,null,2)}
 catch(e){result.textContent="ARCHIVE CONNECTION FAILURE: "+e.message}
};
