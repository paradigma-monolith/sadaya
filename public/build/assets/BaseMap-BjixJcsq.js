import{q as oe,Y as ne,T as le,y as pe,j,u as H,v as ce}from"./vendor-maplibre-B5sYaodf.js";import{a as ue}from"./HybridNavbar-DEbgq1Dg.js";import{o as de,w as x,f as me,i as ke,j as be,n as fe,K as ge,Y as ve,y as he,r as R,s as ye}from"./vendor-ui-Pg2aVmf2.js";import"./inertia-BbW4VVBS.js";import"./vendor-icons-xkuhgbAc.js";import"./useTheme-D9RBw-va.js";const Le={__name:"BaseMap",props:{markers:{type:Array,default:()=>[]},flights:{type:Array,default:()=>[]},selectedFlightHex:{type:String,default:""},vessels:{type:Array,default:()=>[]},selectedVesselMmsi:{type:String,default:""},initialCenter:{type:Array,default:()=>[106.8272,-6.1751]},initialZoom:{type:Number,default:3.5},initialPitch:{type:Number,default:35},initialBearing:{type:Number,default:0},height:{type:String,default:"540px"},styleType:{type:String,default:"osm"}},emits:["selectMarker","selectFlight","selectVessel","mapMove","mapLoaded"],setup(q,{expose:J,emit:Q}){const{isCollapsed:X,isOpen:ee}=ue(),a=q,u=Q,m=R(null),s=ye(null),k=R("osm"),L=R(null);let S=[],F=[],_=[],b=null,f=null,c=null;const l=e=>String(e??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#39;"),d=(e,t,r,i={})=>({version:8,sources:{"raster-tiles":{type:"raster",tiles:e.map(o=>t.replace("{s}",o)),tileSize:256,attribution:r}},layers:[{id:"raster-tiles-layer",type:"raster",source:"raster-tiles",minzoom:0,maxzoom:20,paint:i}]}),w={osm:d(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),osmde:d(["a","b","c"],"https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),hot:d(["a","b","c"],"https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),light:d(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),dark:d(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),voyager:d(["a","b","c"],"https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors")},$=()=>typeof document>"u"?!1:document.documentElement.classList.contains("dark"),Z=e=>e==="auto"?$()?w.dark:w.osm:w[e]||w.osm,K=()=>{S.forEach(e=>e.remove()),S=[]},Y=()=>{F.forEach(e=>e.remove()),F=[]},C=()=>{s.value&&(Y(),(a.flights||[]).forEach(e=>{const t=Number(e?.lat),r=Number(e?.lng);if(!Number.isFinite(t)||!Number.isFinite(r))return;const i=!!(a.selectedFlightHex&&e.hex===a.selectedFlightHex),o=e.phase==="approach"||e.phase==="ground",p=Number.isFinite(Number(e.track_deg))?Number(e.track_deg):0,v=i?"#99CC33":o?"#f59e0b":"#0ea5e9",h=i?"#003B36":"#ffffff",n=document.createElement("div");n.className="maplibre-flight-marker",n.style.cursor="pointer",n.style.zIndex=i?"30":"22";const y=l(e.callsign||e.hex||"FLT"),B=l(e.aircraft_desc||e.aircraft_type||"Pesawat"),P=l(e.registration||"-"),O=l(e.airline||"Maskapai"),E=l(e.phase_label||"Lintas Udara"),I=l(e.nearest_airport_code||"BDO"),A=e.on_ground?"Di Darat":`${Number(e.altitude_ft||0).toLocaleString("id-ID")} ft`,D=`${Number(e.ground_speed_kmh||0).toLocaleString("id-ID")} km/j`;n.innerHTML=`
      <div style="display: flex; flex-direction: column; align-items: center; transform: translateY(-2px);">
        <div style="width: 26px; height: 26px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; background: ${i?"rgba(0, 88, 81, 0.92)":"rgba(15, 23, 42, 0.72)"}; border: ${i?"2px solid #99CC33":"1.5px solid rgba(255,255,255,0.85)"}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
          <svg viewBox="0 0 24 24" width="15" height="15" style="transform: rotate(${p}deg); transition: transform 0.3s ease;">
            <path d="M21 16v-2l-8-5V3.5A1.5 1.5 0 0 0 11.5 2 1.5 1.5 0 0 0 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z" fill="${v}" stroke="${h}" stroke-width="0.6" />
          </svg>
        </div>
        <span style="margin-top: 2px; padding: 0 4px; border-radius: 4px; background: ${i?"#005851":"rgba(15, 23, 42, 0.84)"}; color: ${i?"#d9f99d":"#f8fafc"}; border: 1px solid ${i?"#99CC33":"rgba(255,255,255,0.22)"}; font-family: ui-monospace, monospace; font-size: 9px; font-weight: 700; line-height: 1.35; white-space: nowrap;">
          ${y}
        </span>
      </div>
    `;const V=new j({offset:16,closeButton:!0,closeOnClick:!0,maxWidth:"225px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${y}</span>
            <span>${O}</span>
          </div>
          <span class="bkk-popup-status">${E}</span>
        </div>
        <div class="bkk-popup-rows">
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Registrasi</span>
            <span class="bkk-popup-val">${P}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tipe</span>
            <span class="bkk-popup-val">${B}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Ketinggian / Kec</span>
            <span class="bkk-popup-val">${A} &bull; ${D}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${e.nearest_distance_km??0} km dari ${I} (${p}&deg;)
          </div>
        </div>
      </div>
    `),ie=new H({element:n}).setLngLat([r,t]).setPopup(V).addTo(s.value);n.addEventListener("click",()=>{u("selectFlight",e)}),F.push(ie)}))},W=()=>{_.forEach(e=>e.remove()),_=[]},M=()=>{s.value&&(W(),(a.vessels||[]).forEach(e=>{const t=Number(e?.lat),r=Number(e?.lng);if(!Number.isFinite(t)||!Number.isFinite(r))return;const i=!!(a.selectedVesselMmsi&&e.mmsi===a.selectedVesselMmsi),o=!!e.in_west_java_corridor,p=Number.isFinite(Number(e.course_deg))?Number(e.course_deg):0,v=i?"#99CC33":o?"#14b8a6":"#6366f1",h=i?"#003B36":"#ffffff",n=document.createElement("div");n.className="maplibre-vessel-marker",n.style.cursor="pointer",n.style.zIndex=i?"29":"21";const y=l(e.name||`Kapal ${e.mmsi}`),B=l(e.mmsi||"-"),P=l(e.imo||"-"),O=l(e.vessel_type||"Kapal AIS"),E=l(e.destination||"-"),I=l(e.nearest_port_code||"PTB"),A=`${Number(e.speed_kts||0).toFixed(1)} kts`;n.innerHTML=`
      <div style="display: flex; flex-direction: column; align-items: center; transform: translateY(-2px);">
        <div style="width: 24px; height: 24px; border-radius: 6px; display: flex; align-items: center; justify-content: center; background: ${i?"#005851":"rgba(15, 23, 42, 0.78)"}; border: ${i?"2px solid #99CC33":"1.5px solid rgba(94, 234, 212, 0.85)"}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
          <svg viewBox="0 0 24 24" width="13" height="13" style="transform: rotate(${p}deg); transition: transform 0.3s ease;">
            <path d="M12 2L19 20L12 16.5L5 20L12 2Z" fill="${v}" stroke="${h}" stroke-width="1" />
          </svg>
        </div>
        <span style="margin-top: 2px; padding: 0 4px; border-radius: 4px; background: ${i?"#005851":"rgba(15, 23, 42, 0.84)"}; color: ${i?"#d9f99d":"#99f6e4"}; border: 1px solid ${i?"#99CC33":"rgba(20, 184, 166, 0.45)"}; font-family: ui-monospace, monospace; font-size: 8.5px; font-weight: 700; line-height: 1.35; white-space: nowrap; max-width: 96px; overflow: hidden; text-overflow: ellipsis;">
          ${y}
        </span>
      </div>
    `;const D=new j({offset:16,closeButton:!0,closeOnClick:!0,maxWidth:"225px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${B}</span>
            <span>${y}</span>
          </div>
          <span class="bkk-popup-status">${O}</span>
        </div>
        <div class="bkk-popup-rows">
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">IMO / Kec</span>
            <span class="bkk-popup-val">${P} &bull; ${A}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tujuan</span>
            <span class="bkk-popup-val">${E}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${e.nearest_distance_km??0} km ke Pel. ${I} (${p}&deg;)
          </div>
        </div>
      </div>
    `),V=new H({element:n}).setLngLat([r,t]).setPopup(D).addTo(s.value);n.addEventListener("click",()=>{u("selectVessel",e)}),_.push(V)}))},g=()=>{s.value&&(K(),a.markers.forEach(e=>{if(!e.coordinates||e.coordinates.length<2)return;const t=document.createElement("div");t.className="maplibre-custom-marker",t.style.width="38px",t.style.height="38px",t.style.cursor="pointer",t.style.zIndex="15",t.setAttribute("data-node-id",e.id);const r=!!(e.is_hq||e.no===1||e.id==="jkt-01"),i=L.value?L.value===e.id:r,o=e.flag||e.short_code||e.shortCode||"📍",p=r?"#00A99D":"#99CC33";t.innerHTML=`
      <div class="bkk-radar-marker" style="position: relative; width: 46px; height: 46px; display: flex; align-items: center; justify-content: center;">
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.75; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) infinite; background-color: ${p};"></span>
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.5; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) 0.7s infinite; border: 1.5px solid ${p};"></span>
        <span style="position: absolute; width: 42px; height: 42px; border-radius: 9999px; border: 1.5px dashed ${i?"#99CC33":"rgba(0, 169, 157, 0.65)"}; animation: maplibre-radar-spin 6s linear infinite;"></span>
        <div style="position: relative; z-index: 10; display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 9999px; box-shadow: 0 0 14px ${p}, 0 4px 6px -1px rgba(0, 0, 0, 0.45); border: 2px solid ${r?"#99CC33":"#ffffff"}; background: ${r?"linear-gradient(135deg, #003B36, #00A99D)":"linear-gradient(135deg, #005851, #00A99D)"}; color: #ffffff; font-size: ${o.length>2?"9.5px":"11px"}; font-family: monospace; font-weight: 900; cursor: pointer; transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);">
          ${o}
        </div>
      </div>
    `;const v=new j({offset:18,closeButton:!0,closeOnClick:!0,maxWidth:"215px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${o}</span>
            <span>${e.short_name||e.name}</span>
          </div>
          <span class="bkk-popup-status">
            ${e.status||"ONLINE"}
          </span>
        </div>
        <div class="bkk-popup-rows">
          ${Array.isArray(e.popupRows)&&e.popupRows.length?e.popupRows.map(n=>`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">${n.label}</span>
            <span class="bkk-popup-val" ${n.color?`style="color: ${n.color};"`:""}>${n.value}</span>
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
    `),h=new H({element:t}).setLngLat(e.coordinates).setPopup(v).addTo(s.value);t.addEventListener("click",()=>{L.value=e.id,u("selectMarker",e)}),S.push(h)}))},N=e=>{const t=e||s.value;if(!t||!a.markers||a.markers.length<2)return;const r=a.markers.find(o=>o.is_hq||o.no===1)||a.markers[0];if(!r||!r.coordinates)return;const i=a.markers.filter(o=>o.id!==r.id&&o.coordinates&&o.coordinates.length>=2).map(o=>({type:"Feature",geometry:{type:"LineString",coordinates:[r.coordinates,o.coordinates]}}));if(t.getSource("bkk-wilker-links"))t.getSource("bkk-wilker-links").setData({type:"FeatureCollection",features:i});else{t.addSource("bkk-wilker-links",{type:"geojson",data:{type:"FeatureCollection",features:i}});const o=k.value==="dark";t.getLayer("bkk-wilker-links-glow")||t.addLayer({id:"bkk-wilker-links-glow",type:"line",source:"bkk-wilker-links",paint:{"line-color":o?"#2e6000":"#99CC33","line-width":6,"line-opacity":o?.55:.45,"line-blur":2}}),t.getLayer("bkk-wilker-links-layer")||t.addLayer({id:"bkk-wilker-links-layer",type:"line",source:"bkk-wilker-links",paint:{"line-color":o?"#003b36":"#00A99D","line-width":2.2,"line-dasharray":[3,2],"line-opacity":.95}})}},te=()=>{if(!m.value)return;s.value&&(s.value.remove(),s.value=null);const e=Z(a.styleType);k.value=a.styleType==="auto"?$()?"dark":"light":a.styleType;const t=new oe({container:m.value,style:e,center:a.initialCenter,zoom:a.initialZoom,pitch:a.initialPitch,bearing:a.initialBearing,attributionControl:!1});t.addControl(new ne({visualizePitch:!0}),"top-right"),t.addControl(new le,"top-right"),t.addControl(new pe({unit:"metric"}),"bottom-left"),t.on("load",()=>{s.value=t,N(t),g(),C(),M();const r=t.getCenter();u("mapMove",{lng:Number(r.lng.toFixed(4)),lat:Number(r.lat.toFixed(4)),zoom:Number(t.getZoom().toFixed(2)),pitch:Number(t.getPitch().toFixed(0)),bearing:Number(t.getBearing().toFixed(0))}),u("mapLoaded",t)}),t.on("move",()=>{const r=t.getCenter();u("mapMove",{lng:Number(r.lng.toFixed(4)),lat:Number(r.lat.toFixed(4)),zoom:Number(t.getZoom().toFixed(2)),pitch:Number(t.getPitch().toFixed(0)),bearing:Number(t.getBearing().toFixed(0))})}),s.value=t,g(),C(),M()},U=(e,t=12,r=45,i=0)=>{s.value&&s.value.flyTo({center:e,zoom:t,pitch:r,bearing:i,essential:!0,speed:1.2,curve:1.4})},z=e=>{if(!s.value)return;k.value=e==="auto"?$()?"dark":"light":e;const t=Z(e);s.value.setStyle(t),s.value.once("style.load",()=>{g(),C(),M(),N(s.value)})},G=(e={top:45,bottom:75,left:50,right:75})=>{if(!s.value||!a.markers||a.markers.length===0)return;const t=new ce;a.markers.forEach(r=>{r.coordinates&&r.coordinates.length>=2&&t.extend(r.coordinates)}),t.isEmpty()||s.value.fitBounds(t,{padding:e,maxZoom:10.5,pitch:25,bearing:0,duration:900})},se=()=>{a.markers&&a.markers.length>0?G({top:45,bottom:75,left:50,right:75}):U(a.initialCenter,a.initialZoom,a.initialPitch,a.initialBearing)},ae=()=>{if(!s.value)return;const t=s.value.getPitch()>20?0:60;s.value.easeTo({pitch:t,duration:600})};let T=!1;const re=()=>s.value?T?(c&&clearInterval(c),c=null,T=!1,!1):(T=!0,c=setInterval(()=>{if(!s.value)return;const e=s.value.getBearing();s.value.setBearing((e+1)%360)},50),!0):!1;return de(()=>{te(),typeof ResizeObserver<"u"&&m.value&&(b=new ResizeObserver(()=>{s.value&&s.value.resize()}),b.observe(m.value)),typeof MutationObserver<"u"&&typeof document<"u"&&(f=new MutationObserver(e=>{for(const t of e)if(t.attributeName==="class"&&a.styleType==="auto"){($()?"dark":"light")!==k.value&&z("auto");break}}),f.observe(document.documentElement,{attributes:!0}))}),x(()=>a.markers,()=>{g(),N(s.value)},{deep:!0}),x(()=>[a.flights,a.selectedFlightHex],()=>{C()},{deep:!0}),x(()=>[a.vessels,a.selectedVesselMmsi],()=>{M()},{deep:!0}),x(()=>a.styleType,e=>{z(e)}),x([X,ee],()=>{[50,120,200,280,350].forEach(e=>{setTimeout(()=>{s.value&&s.value.resize()},e)})}),me(()=>{c&&(clearInterval(c),c=null),b&&(b.disconnect(),b=null),f&&(f.disconnect(),f=null),K(),Y(),W(),s.value&&(s.value.remove(),s.value=null)}),J({getMapInstance:()=>s.value,flyTo:U,setStyle:z,resetView:se,fitAllMarkers:G,toggle3DPitch:ae,toggleOrbit:re,renderMarkers:g,renderNetworkLines:N}),(e,t)=>(ke(),be("div",{class:he(["relative w-full h-full overflow-hidden bg-slate-100 dark:bg-[#0b151a]",{"bkk-map-dark-canvas":k.value==="dark"}])},[fe("div",{ref_key:"mapContainer",ref:m,style:ge({height:q.height,width:"100%"}),class:"w-full h-full"},null,4),ve(e.$slots,"overlay")],2))}};export{Le as default};
