const fs = require('fs');
const assert = require('node:assert/strict');
const {JSDOM} = require('jsdom');
const root = __dirname + '/../';
async function fixture(answer='DELETE') {
  const dom = new JSDOM(`<body><div class="sc-files-page"><div id="sc-files-feedback" class="hide"></div>
    <div id="sc-external-selection" class="hide" data-failed="Failed" data-session="Session expired" data-login-url="/authentication/login" data-login-label="Login" data-saving="Adding">
    <span class="sc-selected-file-name"></span><button id="sc-add-selected-file">Add selected file</button><button id="sc-cancel-selected-file">Cancel</button></div>
    <table><tbody><tr id="file-row"><td><form class="sc-file-remove-form" action="/clients/remove_uploaded_file/351"><input name="csrf_fixture" value="token"><button type="submit">Remove</button></form></td></tr></tbody></table></div>
    <script id="sc-delete-config" type="application/json">${JSON.stringify({basePath:'/',actionPattern:'(?:^|_)(?:delete|remove)(?:_|$)',title:'Delete',cancel:'Cancel',instruction:'Type DELETE'})}</script></body>`,
    {url:'https://portal.example/clients/files',runScripts:'outside-only',pretendToBeVisual:true});
  const w=dom.window;
  w.eval(fs.readFileSync(require.resolve('jquery/dist/jquery.js'),'utf8'));
  w.site_url='https://portal.example/';w.prompt=()=>answer;
  w.eval(fs.readFileSync(root+'assets/js/sc-delete-confirmation.js','utf8'));
  const requests=[];
  w.jQuery.ajax=options=>{const result=w.jQuery.Deferred();requests.push({options,result});return result.promise();};
  w.eval(fs.readFileSync(root+'assets/themes/smartchoice/js/customer-files.js','utf8'));
  await new Promise(r=>w.setTimeout(r,10));
  return {w,$:w.jQuery,requests};
}
(async()=>{
  let t=await fixture();
  t.w.customerExternalFileUpload([{name:'<img src=x onerror=alert(1)>.txt',link:'https://www.dropbox.com/test'}],'dropbox');
  assert.equal(t.requests.length,0,'Picking a cloud file does not silently save it');
  assert.equal(t.$('.sc-selected-file-name img').length,0,'Picked filename is rendered as text');
  assert.equal(t.$('#sc-external-selection').hasClass('hide'),false);
  t.$('#sc-cancel-selected-file').trigger('click');t.$('#sc-add-selected-file').trigger('click');
  assert.equal(t.requests.length,0,'Cancellation leaves the server unchanged');
  t.w.customerExternalFileUpload([{name:'test.txt',link:'https://www.dropbox.com/test'}],'dropbox');
  t.$('#sc-add-selected-file').trigger('click').trigger('click');
  assert.equal(t.requests.length,1,'Double click creates one save request');
  assert.equal(t.requests[0].options.dataType,'json');
  t.requests[0].result.reject({status:200},'parsererror');
  assert.match(t.$('#sc-files-feedback').text(),/Session expired/);
  assert.equal(t.w.location.pathname,'/clients/files','Expired session response cannot navigate customer away');
  assert.equal(t.$('#sc-external-selection').hasClass('hide'),false,'Failed selection remains available for retry');
  assert.equal(t.$('#sc-add-selected-file').prop('disabled'),false);
  t=await fixture('');t.$('form button')[0].click();await new Promise(r=>t.w.setTimeout(r,0));
  assert.equal(t.requests.length,0,'Cancelled deletion does not send a request');
  t=await fixture();t.$('form button')[0].click();await new Promise(r=>t.w.setTimeout(r,0));
  assert.equal(t.requests.length,1,'Confirmed deletion sends a request');
  assert.match(t.requests[0].options.data,/delete_confirmation=DELETE/);
  assert.match(t.requests[0].options.data,/csrf_fixture=token/);
  t.requests[0].result.reject({status:419},'error');
  assert.equal(t.$('#file-row').length,1,'Failed removal leaves file row intact');
  assert.equal(t.w.location.pathname,'/clients/files','Failed removal does not navigate or logout');
  t.$('form button')[0].click();await new Promise(r=>t.w.setTimeout(r,0));
  t.requests[1].result.resolve({success:true,message:'Link removed; original remains in Dropbox'});
  assert.equal(t.$('#file-row').length,0,'Saved removal updates the visible list');
  assert.match(t.$('#sc-files-feedback').text(),/original remains/);
  console.log('PASS explicit Add, cancellation, safe filenames, double click, expired session, confirmed removal, CSRF and removal failures');
})().catch(e=>{console.error(e);process.exitCode=1;});
