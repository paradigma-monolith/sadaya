import{q as ve,Y as ye,T as xe,y as we,j as K,u as Z,v as se}from"./vendor-maplibre-B5sYaodf.js";import{a as $e}from"./HybridNavbar-DiAZV0sQ.js";import{b as Ne,p as ae}from"./GeospatialDeck-BWcXAFrm.js";import{o as Ce,w as f,f as Fe,i as Le,j as Me,n as Se,K as _e,Y as ze,y as Be,r as q,s as Te}from"./vendor-ui-Pg2aVmf2.js";import"./inertia-Bpu3fP1j.js";import"./vendor-icons-CSyyThyu.js";import"./useTheme-D9RBw-va.js";import"./_plugin-vue_export-helper-DlAUqK2U.js";const He={__name:"BaseMap",props:{markers:{type:Array,default:()=>[]},flights:{type:Array,default:()=>[]},selectedFlightHex:{type:String,default:""},vessels:{type:Array,default:()=>[]},selectedVesselMmsi:{type:String,default:""},showFlights:{type:Boolean,default:!0},showVessels:{type:Boolean,default:!0},showRangeRings:{type:Boolean,default:!0},showHeadingVectors:{type:Boolean,default:!0},initialCenter:{type:Array,default:()=>[106.8272,-6.1751]},initialZoom:{type:Number,default:3.5},initialPitch:{type:Number,default:35},initialBearing:{type:Number,default:0},height:{type:String,default:"540px"},styleType:{type:String,default:"osm"}},emits:["selectMarker","selectFlight","selectVessel","mapMove","mapLoaded"],setup(W,{expose:re,emit:oe}){const{isCollapsed:ie,isOpen:ne}=$e(),a=W,h=oe,x=q(null),r=Te(null),v=q("osm"),T=q(null);let P=[],E=[],D=[],w=null,$=null,m=null;const u=e=>String(e??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#39;"),y=(e,t,o,i={})=>({version:8,sources:{"raster-tiles":{type:"raster",tiles:e.map(s=>t.replace("{s}",s)),tileSize:256,attribution:o}},layers:[{id:"raster-tiles-layer",type:"raster",source:"raster-tiles",minzoom:0,maxzoom:20,paint:i}]}),F={osm:y(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),osmde:y(["a","b","c"],"https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),hot:y(["a","b","c"],"https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),light:y(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),dark:y(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),voyager:y(["a","b","c"],"https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors")},L=()=>typeof document>"u"?!1:document.documentElement.classList.contains("dark"),Y=e=>e==="auto"?L()?F.dark:F.osm:F[e]||F.osm,G=()=>{P.forEach(e=>e.remove()),P=[]},U=()=>{E.forEach(e=>e.remove()),E=[]},M=()=>{r.value&&(U(),a.showFlights&&(a.flights||[]).forEach(e=>{const t=Number(e?.lat),o=Number(e?.lng);if(!Number.isFinite(t)||!Number.isFinite(o))return;const i=!!(a.selectedFlightHex&&e.hex===a.selectedFlightHex),s=e.phase==="approach"||e.phase==="ground",c=Number.isFinite(Number(e.track_deg))?Number(e.track_deg):0,l=i?"#99CC33":s?"#f59e0b":"#0ea5e9",p=i?"#003B36":"#ffffff",n=document.createElement("div");n.className="maplibre-flight-marker",n.style.width="26px",n.style.height="26px",n.style.position="relative",n.style.cursor="pointer",n.style.zIndex=i?"30":"22";const b=u(e.callsign||e.hex||"FLT"),d=u(e.aircraft_desc||e.aircraft_type||"Pesawat"),g=u(e.registration||"-"),k=u(e.airline||"Maskapai"),B=u(e.phase_label||"Lintas Udara"),O=u(e.nearest_airport_code||"BDO"),j=e.on_ground?"Di Darat":`${Number(e.altitude_ft||0).toLocaleString("id-ID")} ft`,I=`${Number(e.ground_speed_kmh||0).toLocaleString("id-ID")} km/j`;n.innerHTML=`
      <div style="width: 26px; height: 26px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; background: ${i?"rgba(0, 88, 81, 0.92)":"rgba(15, 23, 42, 0.72)"}; border: ${i?"2px solid #99CC33":"1.5px solid rgba(255,255,255,0.85)"}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
        <svg viewBox="0 0 24 24" width="15" height="15" style="transform: rotate(${c}deg); transition: transform 0.3s ease;">
          <path d="M21 16v-2l-8-5V3.5A1.5 1.5 0 0 0 11.5 2 1.5 1.5 0 0 0 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z" fill="${l}" stroke="${p}" stroke-width="0.6" />
        </svg>
      </div>
      <span style="position: absolute; top: 28px; left: 50%; transform: translateX(-50%); pointer-events: none; padding: 0 4px; border-radius: 4px; background: ${i?"#005851":"rgba(15, 23, 42, 0.84)"}; color: ${i?"#d9f99d":"#f8fafc"}; border: 1px solid ${i?"#99CC33":"rgba(255,255,255,0.22)"}; font-family: ui-monospace, monospace; font-size: 9px; font-weight: 700; line-height: 1.35; white-space: nowrap;">
        ${b}
      </span>
    `;const H=new K({offset:16,closeButton:!0,closeOnClick:!0,maxWidth:"225px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${b}</span>
            <span>${k}</span>
          </div>
          <span class="bkk-popup-status">${B}</span>
        </div>
        <div class="bkk-popup-rows">
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Registrasi</span>
            <span class="bkk-popup-val">${g}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tipe</span>
            <span class="bkk-popup-val">${d}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Ketinggian / Kec</span>
            <span class="bkk-popup-val">${j} &bull; ${I}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${e.nearest_distance_km??0} km dari ${O} (${c}&deg;)
          </div>
        </div>
      </div>
    `),R=new Z({element:n,anchor:"center"}).setLngLat([o,t]).setPopup(H).addTo(r.value);n.addEventListener("click",()=>{h("selectFlight",e)}),E.push(R)}))},X=()=>{D.forEach(e=>e.remove()),D=[]},S=()=>{r.value&&(X(),a.showVessels&&(a.vessels||[]).forEach(e=>{const t=Number(e?.lat),o=Number(e?.lng);if(!Number.isFinite(t)||!Number.isFinite(o))return;const i=!!(a.selectedVesselMmsi&&e.mmsi===a.selectedVesselMmsi),s=e.source_type==="tangkap_mdh",c=!!e.in_west_java_corridor,l=String(e.risk_level||"hijau").toLowerCase(),p=Number.isFinite(Number(e.course_deg))?Number(e.course_deg):0,n=Number(e.heading_deg),b=Number.isFinite(n)&&n>=0&&n<360&&Number(e.speed_kts||0)>=.5?n:p;let d="#6366f1";i?d="#99CC33":s?d=l==="merah"?"#ef4444":l==="kuning"?"#f59e0b":"#10b981":c&&(d="#14b8a6");const g=i?"#003B36":"#ffffff",k=document.createElement("div");k.className="maplibre-vessel-marker",k.style.width="24px",k.style.height="24px",k.style.position="relative",k.style.cursor="pointer",k.style.zIndex=i?"29":"21";const B=u(e.name||`Kapal ${e.mmsi}`),O=u(s?e.registration_no||e.mmsi:e.mmsi||"-"),j=u(e.imo||"-"),I=u(s?`MDH ${(e.risk_level||"hijau").toUpperCase()}`:e.vessel_type||"Kapal AIS"),H=u(e.destination||"-"),R=u(e.origin||"-"),ee=u(e.nearest_port_code||"PTB"),be=`${Number(e.speed_kts||0).toFixed(1)} kts`,me=s?`<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="${d}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="2.5"/><path d="M12 7.5V21"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/></svg>`:`<svg viewBox="0 0 24 24" width="13" height="13" style="transform: rotate(${b}deg); transition: transform 0.3s ease;"><path d="M12 2L19 20L12 16.5L5 20L12 2Z" fill="${d}" stroke="${g}" stroke-width="1" /></svg>`,te=i?"#99CC33":s?d:"rgba(94, 234, 212, 0.85)";k.innerHTML=`
      <div style="width: 24px; height: 24px; border-radius: ${s?"9999px":"6px"}; display: flex; align-items: center; justify-content: center; background: ${i?"#005851":"rgba(15, 23, 42, 0.82)"}; border: ${i?"2px solid #99CC33":`1.5px solid ${te}`}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
        ${me}
      </div>
      <span style="position: absolute; top: 26px; left: 50%; transform: translateX(-50%); pointer-events: none; padding: 0 4px; border-radius: 4px; background: ${i?"#005851":"rgba(15, 23, 42, 0.86)"}; color: ${i?"#d9f99d":s?"#fde68a":"#99f6e4"}; border: 1px solid ${te}; font-family: ui-monospace, monospace; font-size: 8.5px; font-weight: 700; line-height: 1.35; white-space: nowrap; max-width: 96px; overflow: hidden; text-overflow: ellipsis;">
        ${B}
      </span>
    `;const ge=s?`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Asal Pelayaran</span>
            <span class="bkk-popup-val">${R}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Muatan / ABK</span>
            <span class="bkk-popup-val">${Number(e.gross_tonnage||0).toLocaleString("id-ID")} GT &bull; ${Number(e.crew_count||0)} ABK</span>
          </div>
          <div class="bkk-popup-addr">
            Sandar: Pel. ${ee} (${u(e.arrival_date||"-")})
          </div>
        `:`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">IMO / Kec</span>
            <span class="bkk-popup-val">${j} &bull; ${be}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tujuan</span>
            <span class="bkk-popup-val">${H}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${e.nearest_distance_km??0} km ke Pel. ${ee} (${p}&deg;)
          </div>
        `,fe=new K({offset:16,closeButton:!0,closeOnClick:!0,maxWidth:"235px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${O}</span>
            <span>${B}</span>
          </div>
          <span class="bkk-popup-status">${I}</span>
        </div>
        <div class="bkk-popup-rows">
          ${ge}
        </div>
      </div>
    `),he=new Z({element:k,anchor:"center"}).setLngLat([o,t]).setPopup(fe).addTo(r.value);k.addEventListener("click",()=>{h("selectVessel",e)}),D.push(he)}))},N=()=>{r.value&&(G(),a.markers.forEach(e=>{if(!e.coordinates||e.coordinates.length<2)return;const t=document.createElement("div");t.className="maplibre-custom-marker",t.style.width="46px",t.style.height="46px",t.style.cursor="pointer",t.style.zIndex="15",t.setAttribute("data-node-id",e.id);const o=!!(e.is_hq||e.no===1||e.id==="jkt-01"),i=T.value?T.value===e.id:o,s=e.flag||e.short_code||e.shortCode||"📍",c=o?"#00A99D":"#99CC33";t.innerHTML=`
      <div class="bkk-radar-marker" style="position: relative; width: 46px; height: 46px; display: flex; align-items: center; justify-content: center;">
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.75; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) infinite; background-color: ${c};"></span>
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.5; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) 0.7s infinite; border: 1.5px solid ${c};"></span>
        <span style="position: absolute; width: 42px; height: 42px; border-radius: 9999px; border: 1.5px dashed ${i?"#99CC33":"rgba(0, 169, 157, 0.65)"}; animation: maplibre-radar-spin 6s linear infinite;"></span>
        <div style="position: relative; z-index: 10; display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 9999px; box-shadow: 0 0 14px ${c}, 0 4px 6px -1px rgba(0, 0, 0, 0.45); border: 2px solid ${o?"#99CC33":"#ffffff"}; background: ${o?"linear-gradient(135deg, #003B36, #00A99D)":"linear-gradient(135deg, #005851, #00A99D)"}; color: #ffffff; font-size: ${s.length>2?"9.5px":"11px"}; font-family: monospace; font-weight: 900; cursor: pointer; transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);">
          ${s}
        </div>
      </div>
    `;const l=new K({offset:18,closeButton:!0,closeOnClick:!0,maxWidth:"215px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${s}</span>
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
    `),p=new Z({element:t,anchor:"center"}).setLngLat(e.coordinates).setPopup(l).addTo(r.value);t.addEventListener("click",()=>{T.value=e.id,h("selectMarker",e)}),P.push(p)}))},_=e=>{const t=e||r.value;if(!t||!t.isStyleLoaded())return;const o=[];a.showRangeRings&&((a.markers||[]).filter(s=>!s.is_hq&&s.no!==1&&Number.isFinite(Number(s.lat))&&Number.isFinite(Number(s.lng))).forEach(s=>{[25,50].forEach(c=>{o.push({type:"Feature",properties:{radius:c,code:s.shortCode||s.code||""},geometry:{type:"Polygon",coordinates:[Ne(Number(s.lat),Number(s.lng),c,48)]}})})}),o.push({type:"Feature",properties:{kind:"airspace_box"},geometry:{type:"LineString",coordinates:[[106.35,-7.85],[108.95,-7.85],[108.95,-5.9],[106.35,-5.9],[106.35,-7.85]]}}));const i={type:"FeatureCollection",features:o};if(t.getSource("bkk-surveillance-zones")){t.getSource("bkk-surveillance-zones").setData(i);return}t.addSource("bkk-surveillance-zones",{type:"geojson",data:i}),t.addLayer({id:"bkk-surveillance-zones-fill",type:"fill",source:"bkk-surveillance-zones",filter:["==",["geometry-type"],"Polygon"],paint:{"fill-color":"#00A99D","fill-opacity":.04}}),t.addLayer({id:"bkk-surveillance-zones-line",type:"line",source:"bkk-surveillance-zones",paint:{"line-color":v.value==="dark"?"#5eead4":"#00A99D","line-width":1.2,"line-dasharray":[3,3],"line-opacity":.55}})},C=e=>{const t=e||r.value;if(!t||!t.isStyleLoaded())return;const o=[],i=[];a.showHeadingVectors&&(a.showFlights&&(a.flights||[]).forEach(l=>{const p=Number(l?.lat),n=Number(l?.lng),b=Number(l?.ground_speed_kmh||0);if(!Number.isFinite(p)||!Number.isFinite(n)||l?.on_ground||b<=40)return;const d=Math.max(4,Math.min(80,b/12)),g=ae(p,n,Number(l.track_deg||0),d);o.push({type:"Feature",geometry:{type:"LineString",coordinates:[[n,p],g]}})}),a.showVessels&&(a.vessels||[]).forEach(l=>{const p=Number(l?.lat),n=Number(l?.lng),b=Number(l?.speed_kmh||0);if(!Number.isFinite(p)||!Number.isFinite(n)||l?.source_type==="tangkap_mdh"||b<=1)return;const d=Math.max(3,Math.min(25,b/12*2)),g=ae(p,n,Number(l.course_deg||0),d);i.push({type:"Feature",geometry:{type:"LineString",coordinates:[[n,p],g]}})}));const s={type:"FeatureCollection",features:o},c={type:"FeatureCollection",features:i};t.getSource("bkk-air-vectors")?t.getSource("bkk-air-vectors").setData(s):(t.addSource("bkk-air-vectors",{type:"geojson",data:s}),t.addLayer({id:"bkk-air-vectors-layer",type:"line",source:"bkk-air-vectors",paint:{"line-color":"#38bdf8","line-width":2,"line-dasharray":[2,2],"line-opacity":.85}})),t.getSource("bkk-sea-vectors")?t.getSource("bkk-sea-vectors").setData(c):(t.addSource("bkk-sea-vectors",{type:"geojson",data:c}),t.addLayer({id:"bkk-sea-vectors-layer",type:"line",source:"bkk-sea-vectors",paint:{"line-color":"#2dd4bf","line-width":2,"line-dasharray":[2,1.5],"line-opacity":.85}}))},le=(e="all")=>{if(!r.value)return;const t=new se;let o=0;const i=(s,c)=>{const l=Number(s),p=Number(c);Number.isFinite(l)&&Number.isFinite(p)&&(t.extend([l,p]),o+=1)};(e==="all"||e==="flights")&&(a.flights||[]).forEach(s=>i(s.lng,s.lat)),(e==="all"||e==="vessels")&&(a.vessels||[]).forEach(s=>i(s.lng,s.lat)),(e==="all"||o===0)&&(a.markers||[]).forEach(s=>{Array.isArray(s.coordinates)&&s.coordinates.length>=2&&i(s.coordinates[0],s.coordinates[1])}),o>0&&!t.isEmpty()&&r.value.fitBounds(t,{padding:{top:60,bottom:75,left:65,right:65},maxZoom:10.5,pitch:25,bearing:0,duration:850})},pe=()=>{r.value&&r.value.resize()},z=e=>{const t=e||r.value;if(!t||!a.markers||a.markers.length<2)return;const o=a.markers.find(s=>s.is_hq||s.no===1)||a.markers[0];if(!o||!o.coordinates)return;const i=a.markers.filter(s=>s.id!==o.id&&s.coordinates&&s.coordinates.length>=2).map(s=>({type:"Feature",geometry:{type:"LineString",coordinates:[o.coordinates,s.coordinates]}}));if(t.getSource("bkk-wilker-links"))t.getSource("bkk-wilker-links").setData({type:"FeatureCollection",features:i});else{t.addSource("bkk-wilker-links",{type:"geojson",data:{type:"FeatureCollection",features:i}});const s=v.value==="dark";t.getLayer("bkk-wilker-links-glow")||t.addLayer({id:"bkk-wilker-links-glow",type:"line",source:"bkk-wilker-links",paint:{"line-color":s?"#2e6000":"#99CC33","line-width":6,"line-opacity":s?.55:.45,"line-blur":2}}),t.getLayer("bkk-wilker-links-layer")||t.addLayer({id:"bkk-wilker-links-layer",type:"line",source:"bkk-wilker-links",paint:{"line-color":s?"#003b36":"#00A99D","line-width":2.2,"line-dasharray":[3,2],"line-opacity":.95}})}},ce=()=>{if(!x.value)return;r.value&&(r.value.remove(),r.value=null);const e=Y(a.styleType);v.value=a.styleType==="auto"?L()?"dark":"light":a.styleType;const t=new ve({container:x.value,style:e,center:a.initialCenter,zoom:a.initialZoom,pitch:a.initialPitch,bearing:a.initialBearing,attributionControl:!1});t.addControl(new ye({visualizePitch:!0}),"top-right"),t.addControl(new xe,"top-right"),t.addControl(new we({unit:"metric"}),"bottom-left"),t.on("load",()=>{r.value=t,_(t),z(t),C(t),N(),M(),S();const o=t.getCenter();h("mapMove",{lng:Number(o.lng.toFixed(4)),lat:Number(o.lat.toFixed(4)),zoom:Number(t.getZoom().toFixed(2)),pitch:Number(t.getPitch().toFixed(0)),bearing:Number(t.getBearing().toFixed(0))}),h("mapLoaded",t)}),t.on("move",()=>{const o=t.getCenter();h("mapMove",{lng:Number(o.lng.toFixed(4)),lat:Number(o.lat.toFixed(4)),zoom:Number(t.getZoom().toFixed(2)),pitch:Number(t.getPitch().toFixed(0)),bearing:Number(t.getBearing().toFixed(0))})}),r.value=t,N(),M(),S()},J=(e,t=12,o=45,i=0)=>{r.value&&r.value.flyTo({center:e,zoom:t,pitch:o,bearing:i,essential:!0,speed:1.2,curve:1.4})},A=e=>{if(!r.value)return;v.value=e==="auto"?L()?"dark":"light":e;const t=Y(e);r.value.setStyle(t),r.value.once("style.load",()=>{_(r.value),z(r.value),C(r.value),N(),M(),S()})},Q=(e={top:45,bottom:75,left:50,right:75})=>{if(!r.value||!a.markers||a.markers.length===0)return;const t=new se;a.markers.forEach(o=>{o.coordinates&&o.coordinates.length>=2&&t.extend(o.coordinates)}),t.isEmpty()||r.value.fitBounds(t,{padding:e,maxZoom:10.5,pitch:25,bearing:0,duration:900})},ue=()=>{a.markers&&a.markers.length>0?Q({top:45,bottom:75,left:50,right:75}):J(a.initialCenter,a.initialZoom,a.initialPitch,a.initialBearing)},de=()=>{if(!r.value)return;const t=r.value.getPitch()>20?0:60;r.value.easeTo({pitch:t,duration:600})};let V=!1;const ke=()=>r.value?V?(m&&clearInterval(m),m=null,V=!1,!1):(V=!0,m=setInterval(()=>{if(!r.value)return;const e=r.value.getBearing();r.value.setBearing((e+1)%360)},50),!0):!1;return Ce(()=>{ce(),typeof ResizeObserver<"u"&&x.value&&(w=new ResizeObserver(()=>{r.value&&r.value.resize()}),w.observe(x.value)),typeof MutationObserver<"u"&&typeof document<"u"&&($=new MutationObserver(e=>{for(const t of e)if(t.attributeName==="class"&&a.styleType==="auto"){(L()?"dark":"light")!==v.value&&A("auto");break}}),$.observe(document.documentElement,{attributes:!0}))}),f(()=>a.markers,()=>{N(),z(r.value),_(r.value)},{deep:!0}),f(()=>[a.flights,a.selectedFlightHex,a.showFlights],()=>{M(),C(r.value)},{deep:!0}),f(()=>[a.vessels,a.selectedVesselMmsi,a.showVessels],()=>{S(),C(r.value)},{deep:!0}),f(()=>a.showRangeRings,()=>{_(r.value)}),f(()=>a.showHeadingVectors,()=>{C(r.value)}),f(()=>a.styleType,e=>{A(e)}),f([ie,ne],()=>{[50,120,200,280,350].forEach(e=>{setTimeout(()=>{r.value&&r.value.resize()},e)})}),Fe(()=>{m&&(clearInterval(m),m=null),w&&(w.disconnect(),w=null),$&&($.disconnect(),$=null),G(),U(),X(),r.value&&(r.value.remove(),r.value=null)}),re({getMapInstance:()=>r.value,flyTo:J,setStyle:A,resetView:ue,fitAllMarkers:Q,fitTrafficBounds:le,resizeMap:pe,toggle3DPitch:de,toggleOrbit:ke,renderMarkers:N,renderNetworkLines:z}),(e,t)=>(Le(),Me("div",{class:Be(["relative w-full h-full overflow-hidden bg-slate-100 dark:bg-[#0b151a]",{"bkk-map-dark-canvas":v.value==="dark"}])},[Se("div",{ref_key:"mapContainer",ref:x,style:_e({height:W.height,width:"100%"}),class:"w-full h-full"},null,4),ze(e.$slots,"overlay")],2))}};export{He as default};
