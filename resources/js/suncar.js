import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import * as T from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

function buildCar(image) {
    const car = new T.Group();
    const ivory = 0xf6f5e9, green = 0x007452, rubber = 0x19232c, steel = 0xb4c4ce;
    const finishes = new Map();
    function mesh(geometry, color, x=0, y=0, z=0) {
        if (!color.isMaterial && !finishes.has(color)) {
            finishes.set(color,new T.MeshStandardMaterial({color,metalness:color===steel ? .55 : .05, roughness:color===rubber ? .75 : .34}));
        }
        const material=color.isMaterial ? color : finishes.get(color);
        const part = new T.Mesh(geometry, material);
        part.position.set(x,y,z);
        car.add(part);
        return part;
    }
    function box(color,w,h,d,x,y,z,r=0) {
        return mesh(r ? new RoundedBoxGeometry(w,h,d,2,r) : new T.BoxGeometry(w,h,d),color,x,y,z);
    }
    function rod(color,a,b,r) {
        const start = new T.Vector3(...a), end = new T.Vector3(...b);
        const part = mesh(new T.CylinderGeometry(r,r,start.distanceTo(end),12),color);
        part.position.lerpVectors(start,end,.5);
        part.quaternion.setFromUnitVectors(new T.Vector3(0,1,0),end.sub(start).normalize());
    }
    // Share one texture across all decals. Each crop runs clockwise from
    // the upper left of the original 1600 x 900 UGV photograph.
    const map=new T.Texture(image);
    map.colorSpace=T.SRGBColorSpace;
    map.anisotropy=8;
    map.needsUpdate=true;
    const print=new T.MeshStandardMaterial({map,side:T.DoubleSide,roughness:.82});
    const branding=[297,202,533,215,549,319,319,319];
    const sideMark=[301,480,441,489,478,604,307,585];

    // Bilinear sampling straightens perspective without a diagonal seam.
    function patch(corners,u,v) {
        return corners[0].map((value,i)=>T.MathUtils.lerp(
            T.MathUtils.lerp(value,corners[1][i],u),
            T.MathUtils.lerp(corners[3][i],corners[2][i],u),v));
    }
    function panel(points,material,crop) {
        const n=crop ? 12 : 1;
        const geo=new T.PlaneGeometry(1,1,n,n);
        const {position,uv}=geo.attributes;
        const source=crop && [[crop[0],crop[1]],[crop[2],crop[3]],[crop[4],crop[5]],[crop[6],crop[7]]];
        for(let i=0;i<position.count;i++) {
            const u=uv.getX(i),v=1-uv.getY(i);
            const point=typeof points==='function' ? points(u,v) : patch(points,u,v);
            position.setXYZ(i,...point);
            if(source) {
                const [x,y]=patch(source,u,v);
                uv.setXY(i,x/1600,1-y/900);
            }
        }
        geo.computeVertexNormals();
        mesh(geo,material);
    }
    // Side profiles use longitudinal distance and height. Extrude across
    // the axle so both sides share the same rounded mouldings.
    function profile(color, points, x, width, bevel=2) {
        const shape=new T.Shape(points.map(([z,y])=>new T.Vector2(z,y)));
        const geo=new T.ExtrudeGeometry(shape,{depth:width,bevelSegments:3,
            bevelThickness:bevel,bevelSize:bevel});
        geo.rotateY(-Math.PI/2);
        return mesh(geo,color,x+width/2);
    }
    const seam=0x56dca9;
    box(rubber,314,52,860,0,120,0,12);
    box(ivory,324,26,920,0,151,0,6);
    box(ivory,458,24,405,0,151,-5,6);
    box(0x413c38,438,5,394,0,165,-6,2);
    box(ivory,320,112,238,0,218,-341,14);
    box(ivory,455,385,26,0,450,-447,10);
    panel([[-215,632,-433],[215,632,-433],[215,498,-433],[-215,498,-433]],print,branding);
    panel([[215,632,-461],[-215,632,-461],[-215,498,-461],[215,498,-461]],print,branding);
    box(green,455,142,8,0,352,-461,4);
    // The back is unseen in the photograph. Repeat the side identity here.
    panel([[130,406,-466],[-130,406,-466],[-130,298,-466],[130,298,-466]],print,sideMark);
    box(ivory,460,134,30,0,211,-453,9);
    box(ivory,468,42,48,0,133,-462,11);
    box(rubber,191,36,8,0,213,-469,4);
    for(let i=-2;i<=2;i++) box(steel,3,32,4,i*32,213,-474,1);

    // Upholstery, piping and the open tubular driver's seat base.
    box(rubber,414,172,64,0,371,-389,25).rotation.x=-.13;
    box(rubber,417,58,174,0,288,-302,24);
    for(const x of [-135,0,135]) {
        box(0x343237,133,143,32,x,379,-367,15).rotation.x=-.13;
        box(0x242123,133,30,135,x,306,-290,14);
    }
    rod(seam,[-185,455,-398],[185,455,-398],2);
    rod(seam,[-190,301,-216],[190,301,-216],2);
    box(rubber,176,62,180,0,298,80,25);
    box(rubber,172,187,65,0,395,1,30).rotation.x=-.16;
    box(rubber,93,84,57,0,517,-18,20);
    for(const x of [-36,36]) box(0x242224,70,147,24,x,401,28,11).rotation.x=-.16;
    for(const x of [-72,72]) {
        for(const z of [12,144]) rod(rubber,[x,168,z],[x,275,z+12],6);
        rod(rubber,[x,267,0],[x,267,165],6);
        rod(seam,[x,324,28],[x,325,152],2);
        rod(seam,[x,334,31],[x,465,10],2);
        rod(steel,[x*.4,463,0],[x*.4,495,-3],5);
    }
    rod(seam,[-72,320,158],[72,320,158],2);
    box(rubber,365,29,72,0,347,340,12);
    rod(rubber,[0,167,325],[0,383,205],13);
    mesh(new T.TorusGeometry(64,7,10,40),rubber,0,383,205).rotation.x=1.12;
    for(const sign of [-1,1]) {
        rod(rubber,[0,383,205],[sign*64,383,205],5);
        box(rubber,84,36,18,sign*168,218,-470,8);
        box(0xbe2918,69,25,16,sign*164,219,-477,6);
        box(0xff8424,20,24,15,sign*197,219,-478,5);
        const x=sign*225;
        box(green,20,394,36,x,459,-441,6);
        box(green,22,25,690,x,644,-108,6);
        profile(ivory,[[-455,236],[-455,367],[-245,367],[-230,356],[-201,274],[-200,218]],sign*218,28,4);
        box(ivory,15,36,235,sign*224,245,-330,5);
        rod(steel,[sign*164,168,218],[sign*164,330,218],4);
        rod(steel,[sign*164,330,218],[sign*164,330,328],5);
        const edge=sign*237;
        const decal=[[-453,367],[-244,367],[-208,263],[-453,263]];

        const corners=sign<0 ? decal : [decal[1],decal[0],decal[3],decal[2]];
        panel(corners.map(([z,y])=>[edge,y,z]),print,sideMark);
        for(const z of [-326,317]) {
            // Form the arch around the tire, leaving a visible air gap.
            const outline=[[-141,139],[-121,204],[-111,222],[-89,233],
                [89,233],[111,222],[121,204],[141,139],[124,139],
                [101,196],[90,207],[74,214],[-74,214],[-90,207],[-101,196],[-124,139]];
            profile(ivory,outline.map(([dz,y])=>[z+dz,y]),sign*197,82,3);
            if(sign<0) rod(0x28272a,[-198,102,z],[198,102,z],17);
            mesh(new T.CylinderGeometry(98,98,66,64),rubber,sign*198,102,z).rotation.z=Math.PI/2;
            for(const dx of [-23,0,23]) {
                mesh(new T.TorusGeometry(95,6,8,64),0x242222,sign*(198+dx),102,z).rotation.y=Math.PI/2;
            }
            // Recessed hubs with a machined rim and six radial spokes.
            const hub=sign*235;
            mesh(new T.CylinderGeometry(69,69,9,48),0x101923,hub,102,z).rotation.z=Math.PI/2;
            mesh(new T.TorusGeometry(66,5,8,48),steel,sign*240,102,z).rotation.y=Math.PI/2;
            for(let i=0;i<6;i++) {
                const angle=i*Math.PI/3;
                box(steel,8,54,13,sign*241,102+39*Math.cos(angle),z+39*Math.sin(angle),3).rotation.x=angle;
            }
            mesh(new T.CylinderGeometry(22,22,12,32),green,sign*245,102,z).rotation.z=Math.PI/2;
            mesh(new T.TorusGeometry(19,2,6,32),0xc9fa86,sign*252,102,z).rotation.y=Math.PI/2;
        }
        for(const z of [-375,144]) rod(steel,[x,650,z],[x,726,z],7);
        rod(steel,[x,701,-375],[x,701,144],5);
        box(steel,20,9,566,x,716,-110,3);
    }
    // Use the same curve for the glass, its seal, the pillars and sun strip.
    const glass=new T.MeshPhysicalMaterial({color:0x96bfd3,transparent:true,opacity:.23,
        roughness:.14,side:T.DoubleSide,depthWrite:false});
    function screen(x,t) {
        return [x,637-285*t,222+312*t-104*t*t+12*(1-(x/201)**2)];
    }
    const steps=16;
    const frame=[];
    for(let i=0;i<=steps;i++) {
        const t=i/steps;
        const [,y,z]=screen(201,t);
        frame.push([z,y]);
        if(!i) continue;
        const prev=(i-1)/steps;
        for(let j=0;j<6;j++) {
            const left=-192+j*64, right=left+64;
            const strip=[screen(left,prev),screen(right,prev),screen(right,t),screen(left,t)];
            panel(strip,glass);
        }
        for(const sign of [-1,1]) rod(rubber,screen(191*sign,prev),screen(191*sign,t),7);
    }
    for(const sign of [-1,1]) {
        profile(ivory,[...frame.map(([z,y])=>[z+6,y]),...frame.slice().reverse().map(([z,y])=>[z-35,y])],sign*209,35,4);
    }
    for(const t of [0,1]) {
        for(let i=-3;i<3;i++) rod(rubber,screen(i*64,t),screen((i+1)*64,t),7);
    }
    box(green,395,16,30,0,635,223,7);
    // Follow the curved glass so the banner and pass stay on its surface.
    function windshieldDecal(left,right,top,bottom,crop) {
        panel((u,v)=>{
            const point=screen(T.MathUtils.lerp(left,right,u),T.MathUtils.lerp(top,bottom,v));
            point[2]+=2;
            return point;
        },print,crop);
    }
    windshieldDecal(-182,182,.044,.225,[791,186,984,201,1029,258,830,251]);
    windshieldDecal(42,99,.766,.965,[1015,409,1061,407,1078,469,1034,472]);
    // Rounded nose and integrated headlights.
    profile(ivory,[[308,233],[305,312],[319,342],[345,355],[435,355],
        [448,347],[465,308],[476,252],[476,226]],0,448,6);
    box(ivory,458,95,58,0,185,449,10);
    box(ivory,475,66,77,0,116,464,18);
    box(ivory,446,14,85,0,86,452,6);
    panel([[-210,347,460],[210,347,460],[214,287,481],[-214,287,481]],print,[925,534,1185,505,1203,547,942,579]);
    box(rubber,442,68,16,0,194,479,8);
    const led=new T.MeshStandardMaterial({color:0xfaffff,emissive:0xb8f4ff,emissiveIntensity:1.4});
    for(const sign of [-1,1]) {
        box(led,80,23,9,sign*153,199,490,4);
        box(0xff9a29,13,31,9,sign*205,196,490,4);
    }
    for(const y of [176,194,212]) box(steel,176,5,9,0,y,489,2);
    panel([[-175,140,505],[-121,140,505],[-121,94,505],[-175,94,505]],print,
        [1011,698,1057,689,1060,731,1014,742]);
    box(rubber,187,32,8,0,116,503,4);
    box(green,150,6,4,0,116,508,2);
    box(ivory,466,25,692,0,647,-108,9);
    box(0x262627,505,9,860,0,714,-101,4);
    box(steel,523,17,876,0,725,-101,4);
    // A glossy cover catches the sun only at the glass reflection angle.
    const solarGlass=new T.MeshPhysicalMaterial({
        color:0x10223a, roughness:.38, metalness:.24, clearcoat:1, clearcoatRoughness:.16,
    });
    box(solarGlass,513,4,866,0,735,-101);
    for(let i=-4;i<=4;i++) box(steel,510,1,2,0,738,-101+i*94);
    for(let i=-2;i<=2;i++) box(steel,2,1,864,i*97,738,-101);
    // Static parts share transforms. Batch by finish to reduce mobile draw calls.
    const batches=new Map();
    for (const part of car.children) {
        part.updateMatrix();
        const geo=part.geometry.index ? part.geometry.toNonIndexed() : part.geometry;
        geo.applyMatrix4(part.matrix);
        if (!batches.has(part.material)) batches.set(part.material,[]);
        batches.get(part.material).push(geo);
    }
    car.clear();
    for (const [material,parts] of batches) mesh(mergeGeometries(parts),material);
    return car;
}

export async function mount(stage) {
    const image=stage.querySelector('img');
    await image.decode();
    const renderer=new T.WebGLRenderer({alpha:true,antialias:true});
    renderer.setPixelRatio(Math.min(devicePixelRatio,1.75));
    const scene=new T.Scene(), camera=new T.PerspectiveCamera(27,1,100,5000);
    const car=buildCar(image);
    const sunlight=stage.querySelector('[data-solar-light]');
    const sun=new T.DirectionalLight(0xffdfad,1);
    scene.add(sun);
    car.position.y=-365;
    const key=new T.DirectionalLight(0xfff4e7,2.0);
    const rim=new T.DirectionalLight(0xafffea,2.1);
    rim.position.set(3,4,-5);
    scene.add(car,key,rim,new T.HemisphereLight(0xffffff,0xc9cedf,1.85));
    const shade=document.createElement('canvas');
    shade.width=shade.height=128;
    const ctx=shade.getContext('2d');
    const gradient=ctx.createRadialGradient(64,64,0,64,64,64);
    gradient.addColorStop(0,'rgba(0,0,0,.95)');
    gradient.addColorStop(1,'rgba(0,0,0,0)');
    ctx.fillStyle=gradient;
    ctx.fillRect(0,0,128,128);
    const shadow=new T.Mesh(new T.PlaneGeometry(860,1410),
        new T.MeshBasicMaterial({map:new T.CanvasTexture(shade),transparent:true,depthWrite:false}));
    shadow.rotation.x=-Math.PI/2;
    scene.add(shadow);
    const canvas=renderer.domElement;
    canvas.style.cssText='width:100%;height:100%;touch-action:pan-y;cursor:grab';
    canvas.tabIndex=0;
    canvas.setAttribute('aria-label','UGV Sun Car 360° · Arrow keys to rotate, Escape to reset');
    const motion=matchMedia('(prefers-reduced-motion: reduce)');
    const homeTilt=.15;
    let yaw=0,pitch=homeTilt,target=0,tilt=homeTilt,drag=null,visible=true,frame,last=0;
    function draw(time) {
        frame=null;
        if(!visible) return;
        const ease=motion.matches?1:1-Math.exp(-Math.min(50,time-last)/105);
        last=time;
        yaw+=(target-yaw)*ease;
        pitch+=(tilt-pitch)*ease;
        const angle=yaw-.84, elevation=.07+pitch;
        stage.style.setProperty('--floor-opacity',String(1-T.MathUtils.smoothstep(Math.abs(elevation),.24,.8)));
        // Allow for the diagonal from the roof to the opposite tire.
        const distance=2650+525*Math.min(1,Math.abs(elevation)/.62);
        const radius=distance*Math.cos(elevation);
        camera.position.set(radius*Math.sin(angle),distance*Math.sin(elevation),radius*Math.cos(angle));
        camera.lookAt(0,0,0);
        key.position.set(-3+4*Math.sin(yaw),5+pitch*3,4);
        car.position.y=-365+(motion.matches?0:7*Math.sin(time*.00145));
        shadow.position.set(-key.position.x*16,-377,-38);
        shadow.material.opacity=Math.min(1,(1+Math.cos(time*.00145)*.04)*Math.max(0,elevation*10));
        // Keep the warm backlight aligned with the glow in camera space.
        // Its highlight travels across the glass naturally as the view changes.
        const lightLevel=1-T.MathUtils.smoothstep(Math.abs(elevation),.26,.62);
        sunlight.style.opacity=String(lightLevel);
        sun.position.set(.077,.206,-1).applyAxisAngle(scene.up,angle);
        sun.intensity=lightLevel*1.25;
        renderer.render(scene,camera);
        if(!motion.matches) schedule();
    }
    function schedule() {
        if(visible && !frame) frame=requestAnimationFrame(draw);
    }
    let heldView=false;
    const controls=stage.nextElementSibling.querySelectorAll('button');
    const views=[[0,homeTilt],[.84,0],[.84-Math.PI/2,0],[.84-Math.PI,0],[.84,Math.PI/2-.071]];
    let selected=0;
    function select(index) {
        selected=index;
        controls.forEach((button,i)=>button.setAttribute('aria-pressed',String(i===index)));
    }
    controls.forEach((button,index)=>{
        button.onclick=()=>{
            const [turn,height]=views[index];
            // Travel the shortest arc, including after multiple full turns.
            target=turn+Math.round((yaw-turn)/(2*Math.PI))*2*Math.PI;
            tilt=height;
            heldView=index!==0;
            select(index);
            schedule();
        };
    });
    function reset() {
        select(0);
        heldView=false;
        target=Math.round(yaw/(2*Math.PI))*2*Math.PI;
        tilt=homeTilt;
        schedule();
    }
    function rotate(x,y) {
        if(selected!==-1) select(-1);
        target=x;
        tilt=T.MathUtils.clamp(y,-.54,.98);
        schedule();
    }
    canvas.onpointerdown=e=>{
        if(!e.isPrimary) return;
        canvas.setPointerCapture(e.pointerId);
        heldView=true;
        drag={x:e.clientX,y:e.clientY,start:yaw,height:pitch};
        canvas.style.cursor='grabbing';
    };
    canvas.onpointermove=e=>{
        if(!e.isPrimary) return;
        const rect=canvas.getBoundingClientRect();
        if(drag) rotate(drag.start+(drag.x-e.clientX)*7/rect.width,drag.height+(e.clientY-drag.y)*2/rect.height);
        else if(!heldView && e.pointerType==='mouse' && !motion.matches) {
            const turn=Math.round(yaw/(2*Math.PI))*2*Math.PI;
            rotate(turn+(.5-(e.clientX-rect.left)/rect.width)*1.6,homeTilt+(.5-(e.clientY-rect.top)/rect.height)*.78);
        }
    };
    canvas.onlostpointercapture=e=>{
        drag=null;
        canvas.style.cursor='grab';
        if(e.pointerType==='mouse' && !canvas.matches(':hover')) reset();
    };
    canvas.onpointerleave=e=>{if(!drag && selected<=0 && e.pointerType==='mouse') reset()};
    canvas.onblur=()=>{if(selected<=0) reset()};
    canvas.onkeydown=e=>{
        const delta={ArrowLeft:[.28,0],ArrowRight:[-.28,0],ArrowUp:[0,.14],ArrowDown:[0,-.14]}[e.key];
        if(e.key==='Escape') reset();
        if(delta) {
            e.preventDefault();
            heldView=true;
            rotate(target+delta[0],tilt+delta[1]);
        }
    };
    // Keep the chosen side visible after touch release until a double-click or blur.
    canvas.ondblclick=reset;
    function resize(){
        renderer.setSize(stage.clientWidth,stage.clientWidth,false);
        schedule();
    }
    resize();
    stage.append(canvas);
    stage.nextElementSibling.hidden=false;
    new ResizeObserver(resize).observe(stage);
    new IntersectionObserver(([entry])=>{
        visible=entry.isIntersecting;
        schedule();
    }).observe(stage);
    motion.addEventListener('change',schedule);
    canvas.addEventListener('webglcontextlost',()=>{
        sunlight.style.opacity='0';
        visible=false;
        canvas.hidden=true;
        image.hidden=false;
        stage.nextElementSibling.hidden=true;
    });
}
