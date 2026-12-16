document.querySelector('[data-sync-instagram]')?.addEventListener('click',async event=>{
  const button=event.currentTarget,original=button.textContent;
  button.disabled=true;button.textContent='Syncing reels...';
  try{
    const response=await DiranAdminAPI.request('/api/admin/instagram/sync',{method:'POST'}),data=await response.json();
    if(!response.ok)throw new Error(data.error||'Instagram sync failed.');
    alert(data.synced+' reels synced from Instagram.');
    location.reload();
  }catch(error){alert(error.message);}
  finally{button.disabled=false;button.textContent=original;}
});
