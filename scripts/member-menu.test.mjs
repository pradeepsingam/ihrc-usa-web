import test from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {createServer as createHttpServer} from 'node:http';
import {createElement} from 'react';
import {renderToString} from 'react-dom/server';
import {StaticRouter} from 'react-router-dom/server.js';

test('new member URLs retain existing CMS records and menu links use the requested names',async()=>{
 const server=await createServer({mode:'production',server:{middlewareMode:true,hmr:{server:createHttpServer()}},appType:'custom'});
 try{
  const content=await server.ssrLoadModule('/src/content.js');
  content.people['deputy-secretary-general']=[{id:'test-member',name:'Existing member',role:'Member',country:'USA'}];
  content.people['standing-committees']=[{id:'test-representative',name:'Existing representative',role:'Representative',country:'USA'}];
  const data=await server.ssrLoadModule('/src/data.js');
  const {default:App}=await server.ssrLoadModule('/src/App.jsx');
  const seo=await server.ssrLoadModule('/src/seo/metadata.js');
  const render=path=>renderToString(createElement(StaticRouter,{location:path},createElement(App)));
  for(const [path,title,name,old] of [['/members','Members','Existing member','/deputy-secretary-general'],['/representatives','Representatives','Existing representative','/standing-committees']]){
   const html=render(path);
   assert.ok(html.includes('<h1')&&html.includes(name),path+' displays the original member records');
   assert.equal(seo.getMetadata(path).name,title);
   assert.equal(seo.getMetadata(path).noindex,false);
   assert.equal(seo.getMetadata(old).canonical,seo.getMetadata(path).canonical);
   assert.equal(seo.aliases[old],path);
   assert.ok(seo.getRoutes().includes(path));
   assert.ok(!seo.getRoutes().includes(old));
  }
  for(const menus of [data.nav,data.topNav]){
   const members=menus.find(item=>item.l==='Members'||item.l==='Our Members').c;
   assert.deepEqual(members.find(([label])=>label==='Members'),['Members','/members']);
   assert.deepEqual(members.find(([label])=>label==='Representatives'),['Representatives','/representatives']);
   const involved=menus.find(item=>item.l==='Get Involved').c;
   assert.deepEqual(involved.find(([,url])=>url==='/membership'),['Membership Application','/membership']);
  }
  assert.match(render('/members'),/Membership Application/);
 }finally{await server.close();}
});
