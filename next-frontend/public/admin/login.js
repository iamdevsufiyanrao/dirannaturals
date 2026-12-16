const form=document.querySelector('#login-form');
DiranAdminAPI.request('/api/admin/me').then(response=>{if(response.ok)location.replace('/admin/dashboard.html');});
form.addEventListener('submit',async event=>{
  event.preventDefault(); const error=document.querySelector('[data-error]'); const button=form.querySelector('button'); error.hidden=true; button.disabled=true; button.textContent='SIGNING IN...';
  try{const body=Object.fromEntries(new FormData(form));const response=await DiranAdminAPI.request('/api/admin/login',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});const data=await response.json();if(!response.ok)throw new Error(data.error);location.replace('/admin/dashboard.html');}
  catch(err){error.textContent=err.message||'Unable to sign in.';error.hidden=false;button.disabled=false;button.textContent='SIGN IN';}
});
