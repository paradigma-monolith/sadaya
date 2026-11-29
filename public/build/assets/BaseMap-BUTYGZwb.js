import{q as se,Y as re,T as ie,y as ne,j as D,u as I,v as oe}from"./vendor-maplibre-B5sYaodf.js";import{a as le}from"./HybridNavbar-m0qitOPe.js";import{o as pe,w,f as ce,i as ue,j as de,n as ke,K as me,Y as be,y as fe,r as F,s as ge}from"./vendor-ui-Pg2aVmf2.js";import"./inertia-j9K_naB-.js";import"./vendor-icons-xkuhgbAc.js";import"./useTheme-D9RBw-va.js";const Ce={__name:"BaseMap",props:{markers:{type:Array,default:()=>[]},flights:{type:Array,default:()=>[]},selectedFlightHex:{type:String,default:""},initialCenter:{type:Array,default:()=>[106.8272,-6.1751]},initialZoom:{type:Number,default:3.5},initialPitch:{type:Number,default:35},initialBearing:{type:Number,default:0},height:{type:String,default:"540px"},styleType:{type:String,default:"osm"}},emits:["selectMarker","selectFlight","mapMove","mapLoaded"],setup(T,{expose:j,emit:H}){const{isCollapsed:R,isOpen:q}=le(),s=T,d=H,k=F(null),a=ge(null),m=F("osm"),$=F(null);let C=[],N=[],b=null,f=null,l=null;const p=e=>String(e??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#39;"),c=(e,t,r,n={})=>({version:8,sources:{"raster-tiles":{type:"raster",tiles:e.map(i=>t.replace("{s}",i)),tileSize:256,attribution:r}},layers:[{id:"raster-tiles-layer",type:"raster",source:"raster-tiles",minzoom:0,maxzoom:20,paint:n}]}),v={osm:c(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),osmde:c(["a","b","c"],"https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),hot:c(["a","b","c"],"https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),light:c(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),dark:c(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),voyager:c(["a","b","c"],"https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors")},h=()=>typeof document>"u"?!1:document.documentElement.classList.contains("dark"),B=e=>e==="auto"?h()?v.dark:v.osm:v[e]||v.osm,_=()=>{C.forEach(e=>e.remove()),C=[]},O=()=>{N.forEach(e=>e.remove()),N=[]},y=()=>{a.value&&(O(),(s.flights||[]).forEach(e=>{const t=Number(e?.lat),r=Number(e?.lng);if(!Number.isFinite(t)||!Number.isFinite(r))return;const n=!!(s.selectedFlightHex&&e.hex===s.selectedFlightHex),i=e.phase==="approach"||e.phase==="ground",u=Number.isFinite(Number(e.track_deg))?Number(e.track_deg):0,L=n?"#99CC33":i?"#f59e0b":"#0ea5e9",z=n?"#003B36":"#ffffff",o=document.createElement("div");o.className="maplibre-flight-marker",o.style.cursor="pointer",o.style.zIndex=n?"30":"22";const A=p(e.callsign||e.hex||"FLT"),K=p(e.aircraft_desc||e.aircraft_type||"Pesawat"),U=p(e.registration||"-"),G=p(e.airline||"Maskapai"),J=p(e.phase_label||"Lintas Udara"),Q=p(e.nearest_airport_code||"BDO"),X=e.on_ground?"Di Darat":`${Number(e.altitude_ft||0).toLocaleString("id-ID")} ft`,ee=`${Number(e.ground_speed_kmh||0).toLocaleString("id-ID")} km/j`;o.innerHTML=`
      <div style="display: flex; flex-direction: column; align-items: center; transform: translateY(-2px);">
        <div style="width: 26px; height: 26px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; background: ${n?"rgba(0, 88, 81, 0.92)":"rgba(15, 23, 42, 0.72)"}; border: ${n?"2px solid #99CC33":"1.5px solid rgba(255,255,255,0.85)"}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
          <svg viewBox="0 0 24 24" width="15" height="15" style="transform: rotate(${u}deg); transition: transform 0.3s ease;">
            <path d="M21 16v-2l-8-5V3.5A1.5 1.5 0 0 0 11.5 2 1.5 1.5 0 0 0 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z" fill="${L}" stroke="${z}" stroke-width="0.6" />
          </svg>
        </div>
        <span style="margin-top: 2px; padding: 0 4px; border-radius: 4px; background: ${n?"#005851":"rgba(15, 23, 42, 0.84)"}; color: ${n?"#d9f99d":"#f8fafc"}; border: 1px solid ${n?"#99CC33":"rgba(255,255,255,0.22)"}; font-family: ui-monospace, monospace; font-size: 9px; font-weight: 700; line-height: 1.35; white-space: nowrap;">
          ${A}
        </span>
      </div>
    `;const te=new D({offset:16,closeButton:!0,closeOnClick:!0,maxWidth:"225px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${A}</span>
            <span>${G}</span>
          </div>
          <span class="bkk-popup-status">${J}</span>
        </div>
        <div class="bkk-popup-rows">
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Registrasi</span>
            <span class="bkk-popup-val">${U}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tipe</span>
            <span class="bkk-popup-val">${K}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Ketinggian / Kec</span>
            <span class="bkk-popup-val">${X} &bull; ${ee}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${e.nearest_distance_km??0} km dari ${Q} (${u}&deg;)
          </div>
        </div>
      </div>
    `),ae=new I({element:o}).setLngLat([r,t]).setPopup(te).addTo(a.value);o.addEventListener("click",()=>{d("selectFlight",e)}),N.push(ae)}))},g=()=>{a.value&&(_(),s.markers.forEach(e=>{if(!e.coordinates||e.coordinates.length<2)return;const t=document.createElement("div");t.className="maplibre-custom-marker",t.style.width="38px",t.style.height="38px",t.style.cursor="pointer",t.style.zIndex="15",t.setAttribute("data-node-id",e.id);const r=!!(e.is_hq||e.no===1||e.id==="jkt-01"),n=$.value?$.value===e.id:r,i=e.flag||e.short_code||e.shortCode||"📍",u=r?"#00A99D":"#99CC33";t.innerHTML=`
      <div class="bkk-radar-marker" style="position: relative; width: 46px; height: 46px; display: flex; align-items: center; justify-content: center;">
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.75; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) infinite; background-color: ${u};"></span>
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.5; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) 0.7s infinite; border: 1.5px solid ${u};"></span>
        <span style="position: absolute; width: 42px; height: 42px; border-radius: 9999px; border: 1.5px dashed ${n?"#99CC33":"rgba(0, 169, 157, 0.65)"}; animation: maplibre-radar-spin 6s linear infinite;"></span>
        <div style="position: relative; z-index: 10; display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 9999px; box-shadow: 0 0 14px ${u}, 0 4px 6px -1px rgba(0, 0, 0, 0.45); border: 2px solid ${r?"#99CC33":"#ffffff"}; background: ${r?"linear-gradient(135deg, #003B36, #00A99D)":"linear-gradient(135deg, #005851, #00A99D)"}; color: #ffffff; font-size: ${i.length>2?"9.5px":"11px"}; font-family: monospace; font-weight: 900; cursor: pointer; transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);">
          ${i}
        </div>
      </div>
    `;const L=new D({offset:18,closeButton:!0,closeOnClick:!0,maxWidth:"215px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${i}</span>
            <span>${e.short_name||e.name}</span>
          </div>
          <span class="bkk-popup-status">
            ${e.status||"ONLINE"}
          </span>
        </div>
        <div class="bkk-popup-rows">
          ${Array.isArray(e.popupRows)&&e.popupRows.length?e.popupRows.map(o=>`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">${o.label}</span>
            <span class="bkk-popup-val" ${o.color?`style="color: ${o.color};"`:""}>${o.value}</span>
          </div>`).join(""):`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Peran: <strong class="bkk-popup-strong">${e.type||"Wilker"}</strong></span>
            <span class="bkk-popup-ping">${e.ping||"4ms"}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Throughput:</span>
            <span class="bkk-popup-val">${e.connections?Number(e.connections).toLocaleString():"1420"} req/s</span>
          </div>`}
          <div class="bkk-popup-addr">
            📍 ${e.address||e.location||""}
          </div>
        </div>
      </div>
    `),z=new I({element:t}).setLngLat(e.coordinates).setPopup(L).addTo(a.value);t.addEventListener("click",()=>{$.value=e.id,d("selectMarker",e)}),C.push(z)}))},x=e=>{const t=e||a.value;if(!t||!s.markers||s.markers.length<2)return;const r=s.markers.find(i=>i.is_hq||i.no===1)||s.markers[0];if(!r||!r.coordinates)return;const n=s.markers.filter(i=>i.id!==r.id&&i.coordinates&&i.coordinates.length>=2).map(i=>({type:"Feature",geometry:{type:"LineString",coordinates:[r.coordinates,i.coordinates]}}));if(t.getSource("bkk-wilker-links"))t.getSource("bkk-wilker-links").setData({type:"FeatureCollection",features:n});else{t.addSource("bkk-wilker-links",{type:"geojson",data:{type:"FeatureCollection",features:n}});const i=m.value==="dark";t.getLayer("bkk-wilker-links-glow")||t.addLayer({id:"bkk-wilker-links-glow",type:"line",source:"bkk-wilker-links",paint:{"line-color":i?"#2e6000":"#99CC33","line-width":6,"line-opacity":i?.55:.45,"line-blur":2}}),t.getLayer("bkk-wilker-links-layer")||t.addLayer({id:"bkk-wilker-links-layer",type:"line",source:"bkk-wilker-links",paint:{"line-color":i?"#003b36":"#00A99D","line-width":2.2,"line-dasharray":[3,2],"line-opacity":.95}})}},V=()=>{if(!k.value)return;a.value&&(a.value.remove(),a.value=null);const e=B(s.styleType);m.value=s.styleType==="auto"?h()?"dark":"light":s.styleType;const t=new se({container:k.value,style:e,center:s.initialCenter,zoom:s.initialZoom,pitch:s.initialPitch,bearing:s.initialBearing,attributionControl:!1});t.addControl(new re({visualizePitch:!0}),"top-right"),t.addControl(new ie,"top-right"),t.addControl(new ne({unit:"metric"}),"bottom-left"),t.on("load",()=>{a.value=t,x(t),g(),y();const r=t.getCenter();d("mapMove",{lng:Number(r.lng.toFixed(4)),lat:Number(r.lat.toFixed(4)),zoom:Number(t.getZoom().toFixed(2)),pitch:Number(t.getPitch().toFixed(0)),bearing:Number(t.getBearing().toFixed(0))}),d("mapLoaded",t)}),t.on("move",()=>{const r=t.getCenter();d("mapMove",{lng:Number(r.lng.toFixed(4)),lat:Number(r.lat.toFixed(4)),zoom:Number(t.getZoom().toFixed(2)),pitch:Number(t.getPitch().toFixed(0)),bearing:Number(t.getBearing().toFixed(0))})}),a.value=t,g(),y()},P=(e,t=12,r=45,n=0)=>{a.value&&a.value.flyTo({center:e,zoom:t,pitch:r,bearing:n,essential:!0,speed:1.2,curve:1.4})},M=e=>{if(!a.value)return;m.value=e==="auto"?h()?"dark":"light":e;const t=B(e);a.value.setStyle(t),a.value.once("style.load",()=>{g(),y(),x(a.value)})},E=(e={top:45,bottom:75,left:50,right:75})=>{if(!a.value||!s.markers||s.markers.length===0)return;const t=new oe;s.markers.forEach(r=>{r.coordinates&&r.coordinates.length>=2&&t.extend(r.coordinates)}),t.isEmpty()||a.value.fitBounds(t,{padding:e,maxZoom:10.5,pitch:25,bearing:0,duration:900})},Z=()=>{s.markers&&s.markers.length>0?E({top:45,bottom:75,left:50,right:75}):P(s.initialCenter,s.initialZoom,s.initialPitch,s.initialBearing)},Y=()=>{if(!a.value)return;const t=a.value.getPitch()>20?0:60;a.value.easeTo({pitch:t,duration:600})};let S=!1;const W=()=>a.value?S?(l&&clearInterval(l),l=null,S=!1,!1):(S=!0,l=setInterval(()=>{if(!a.value)return;const e=a.value.getBearing();a.value.setBearing((e+1)%360)},50),!0):!1;return pe(()=>{V(),typeof ResizeObserver<"u"&&k.value&&(b=new ResizeObserver(()=>{a.value&&a.value.resize()}),b.observe(k.value)),typeof MutationObserver<"u"&&typeof document<"u"&&(f=new MutationObserver(e=>{for(const t of e)if(t.attributeName==="class"&&s.styleType==="auto"){(h()?"dark":"light")!==m.value&&M("auto");break}}),f.observe(document.documentElement,{attributes:!0}))}),w(()=>s.markers,()=>{g(),x(a.value)},{deep:!0}),w(()=>[s.flights,s.selectedFlightHex],()=>{y()},{deep:!0}),w(()=>s.styleType,e=>{M(e)}),w([R,q],()=>{[50,120,200,280,350].forEach(e=>{setTimeout(()=>{a.value&&a.value.resize()},e)})}),ce(()=>{l&&(clearInterval(l),l=null),b&&(b.disconnect(),b=null),f&&(f.disconnect(),f=null),_(),O(),a.value&&(a.value.remove(),a.value=null)}),j({getMapInstance:()=>a.value,flyTo:P,setStyle:M,resetView:Z,fitAllMarkers:E,toggle3DPitch:Y,toggleOrbit:W,renderMarkers:g,renderNetworkLines:x}),(e,t)=>(ue(),de("div",{class:fe(["relative w-full h-full overflow-hidden bg-slate-100 dark:bg-[#0b151a]",{"bkk-map-dark-canvas":m.value==="dark"}])},[ke("div",{ref_key:"mapContainer",ref:k,style:me({height:T.height,width:"100%"}),class:"w-full h-full"},null,4),be(e.$slots,"overlay")],2))}};export{Ce as default};
