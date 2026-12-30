"""Small modelling helpers shared by the kitchen and the warehouse scenes."""
import math
import bpy
import bmesh
from mathutils import Vector


def reset(w, h, samples, transparent=False):
    bpy.ops.wm.read_factory_settings(use_empty=True)
    s = bpy.context.scene
    s.render.engine = 'CYCLES'
    s.cycles.device = 'CPU'
    s.cycles.samples = samples
    s.cycles.use_denoising = True
    s.cycles.max_bounces = 8
    s.cycles.sample_clamp_indirect = 6
    s.render.resolution_x, s.render.resolution_y = w, h
    s.render.film_transparent = transparent
    s.render.image_settings.file_format = 'PNG'
    s.render.image_settings.color_mode = 'RGBA' if transparent else 'RGB'
    s.view_settings.view_transform = 'AgX'
    s.view_settings.look = 'AgX - Medium High Contrast'
    return s


def srgb(h):
    h = h.lstrip('#')
    c = [int(h[i:i + 2], 16) / 255 for i in (0, 2, 4)]
    return tuple((x / 12.92 if x <= .04045 else ((x + .055) / 1.055) ** 2.4) for x in c) + (1,)


def mat(name, color, rough=.5, metal=0, coat=0, trans=0, emit=0):
    m = bpy.data.materials.new(name)
    m.use_nodes = True
    b = m.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value = srgb(color)
    b.inputs['Roughness'].default_value = rough
    b.inputs['Metallic'].default_value = metal
    b.inputs['Coat Weight'].default_value = coat
    b.inputs['Transmission Weight'].default_value = trans
    if emit:
        b.inputs['Emission Color'].default_value = srgb(color)
        b.inputs['Emission Strength'].default_value = emit
    return m


def wood(name, light, dark, axis='z', scale=1.0, rough=.45):
    """Wood grain: noise stretched along one axis."""
    m = mat(name, light, rough)
    n, l = m.node_tree.nodes, m.node_tree.links
    co = n.new('ShaderNodeTexCoord')
    mp = n.new('ShaderNodeMapping')
    long_, cross = 1.1 * scale, 16 * scale
    mp.inputs['Scale'].default_value = {'z': (cross, cross, long_), 'x': (long_, cross, cross), 'y': (cross, long_, cross)}[axis]
    a = n.new('ShaderNodeTexNoise')
    a.inputs['Scale'].default_value = 1.6
    a.inputs['Detail'].default_value = 9
    a.inputs['Roughness'].default_value = .62
    a.inputs['Distortion'].default_value = .5
    r = n.new('ShaderNodeValToRGB')
    r.color_ramp.elements[0].position, r.color_ramp.elements[1].position = .34, .68
    r.color_ramp.elements[0].color, r.color_ramp.elements[1].color = srgb(dark), srgb(light)
    l.new(co.outputs['Object'], mp.inputs[0])
    l.new(mp.outputs[0], a.inputs['Vector'])
    l.new(a.outputs['Fac'], r.inputs[0])
    l.new(r.outputs[0], n['Principled BSDF'].inputs['Base Color'])
    return m


def stone(name, base, vein, scale=1.3, rough=.22, amount=.05):
    m = mat(name, base, rough)
    n, l = m.node_tree.nodes, m.node_tree.links
    co = n.new('ShaderNodeTexCoord')
    a = n.new('ShaderNodeTexNoise')
    a.inputs['Scale'].default_value = scale
    a.inputs['Detail'].default_value = 12
    a.inputs['Distortion'].default_value = 1.4
    r = n.new('ShaderNodeValToRGB')
    e = r.color_ramp.elements
    e[0].position, e[1].position = .5 - amount, .5 + amount
    e[0].color, e[1].color = srgb(base), srgb(base)
    mid = r.color_ramp.elements.new(.5)
    mid.color = srgb(vein)
    l.new(co.outputs['Object'], a.inputs['Vector'])
    l.new(a.outputs['Fac'], r.inputs[0])
    l.new(r.outputs[0], n['Principled BSDF'].inputs['Base Color'])
    return m


def tiles(name, color, grout, w, h, rough=.15, offset=.5):
    m = mat(name, color, rough)
    n, l = m.node_tree.nodes, m.node_tree.links
    co = n.new('ShaderNodeTexCoord')
    sx = n.new('ShaderNodeSeparateXYZ')
    cx = n.new('ShaderNodeCombineXYZ')
    ad = n.new('ShaderNodeMath')
    b = n.new('ShaderNodeTexBrick')
    b.offset = offset
    c = srgb(color)
    b.inputs['Color1'].default_value = c
    b.inputs['Color2'].default_value = tuple(x * .9 for x in c[:3]) + (1,)
    b.inputs['Mortar'].default_value = srgb(grout)
    b.inputs['Scale'].default_value = 1
    b.inputs['Mortar Size'].default_value = .0022
    b.inputs['Brick Width'].default_value = w
    b.inputs['Row Height'].default_value = h
    l.new(co.outputs['Object'], sx.inputs[0])
    l.new(sx.outputs['X'], ad.inputs[0])
    l.new(sx.outputs['Y'], ad.inputs[1])
    l.new(ad.outputs[0], cx.inputs['X'])
    l.new(sx.outputs['Z'], cx.inputs['Y'])
    l.new(cx.outputs[0], b.inputs['Vector'])
    l.new(b.outputs['Color'], n['Principled BSDF'].inputs['Base Color'])
    return m


def _finish(o, m, bevel):
    bpy.context.collection.objects.link(o)
    if m:
        o.data.materials.append(m)
    if bevel:
        b = o.modifiers.new('b', 'BEVEL')
        b.width, b.segments, b.limit_method = bevel, 3, 'ANGLE'
        b.angle_limit = math.radians(40)
    return o


def box(x, y, z, sx, sy, sz, m, bevel=.0015):
    """Box from its lowest corner. Vertices are in world space so that textures run through."""
    me = bpy.data.meshes.new('box')
    v = [(x + a * sx, y + b * sy, z + c * sz) for a in (0, 1) for b in (0, 1) for c in (0, 1)]
    f = [(0, 1, 3, 2), (4, 6, 7, 5), (0, 4, 5, 1), (2, 3, 7, 6), (0, 2, 6, 4), (1, 5, 7, 3)]
    me.from_pydata(v, [], f)
    return _finish(bpy.data.objects.new('box', me), m, bevel)


def prism(points, y, depth, m, bevel=.01, axis='y'):
    """Side profile (x, z) pushed out along y."""
    me = bpy.data.meshes.new('prism')
    bm = bmesh.new()
    a = [bm.verts.new((p[0], y, p[1])) for p in points]
    b = [bm.verts.new((p[0], y + depth, p[1])) for p in points]
    bm.faces.new(a)
    bm.faces.new(list(reversed(b)))
    for i in range(len(points)):
        j = (i + 1) % len(points)
        bm.faces.new((a[i], b[i], b[j], a[j]))
    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    bm.to_mesh(me)
    return _finish(bpy.data.objects.new('prism', me), m, bevel)


def rod(p, q, r, m, seg=32, bevel=0):
    p, q = Vector(p), Vector(q)
    d = q - p
    bpy.ops.mesh.primitive_cylinder_add(vertices=seg, radius=r, depth=d.length, location=(p + q) / 2)
    o = bpy.context.object
    o.rotation_euler = d.to_track_quat('Z', 'Y').to_euler()
    o.data.materials.append(m)
    for f in o.data.polygons:
        f.use_smooth = len(f.vertices) == 4
    if bevel:
        b = o.modifiers.new('b', 'BEVEL')
        b.width, b.segments, b.limit_method = bevel, 3, 'ANGLE'
    return o


def pipe(points, r, m, smooth=True):
    c = bpy.data.curves.new('pipe', 'CURVE')
    c.dimensions = '3D'
    c.bevel_depth, c.bevel_resolution, c.use_fill_caps = r, 6, True
    s = c.splines.new('NURBS' if smooth else 'POLY')
    s.points.add(len(points) - 1)
    for i, p in enumerate(points):
        s.points[i].co = (*p, 1)
    if smooth:
        s.use_endpoint_u, s.order_u, s.resolution_u = True, 3, 14
    o = bpy.data.objects.new('pipe', c)
    c.materials.append(m)
    bpy.context.collection.objects.link(o)
    return o


def lathe(profile, x, y, z, m, steps=48):
    """Vessel from an (r, z) profile."""
    me = bpy.data.meshes.new('lathe')
    v, f = [], []
    for r, h in profile:
        for i in range(steps):
            t = 2 * math.pi * i / steps
            v.append((x + r * math.cos(t), y + r * math.sin(t), z + h))
    for k in range(len(profile) - 1):
        for i in range(steps):
            j = (i + 1) % steps
            f.append((k * steps + i, k * steps + j, (k + 1) * steps + j, (k + 1) * steps + i))
    me.from_pydata(v, [], f)
    for p in me.polygons:
        p.use_smooth = True
    o = _finish(bpy.data.objects.new('lathe', me), m, 0)
    s = o.modifiers.new('s', 'SOLIDIFY')
    s.thickness = .004
    return o


def area(loc, target, size, power, color='#ffffff', size_y=None):
    d = bpy.data.lights.new('a', 'AREA')
    d.energy, d.size, d.color = power, size, srgb(color)[:3]
    if size_y:
        d.shape, d.size_y = 'RECTANGLE', size_y
    o = bpy.data.objects.new('a', d)
    o.location = loc
    o.rotation_euler = (Vector(target) - Vector(loc)).to_track_quat('-Z', 'Y').to_euler()
    bpy.context.collection.objects.link(o)
    return o


def sun(rot, power, color='#fff1dc', angle=1.5):
    d = bpy.data.lights.new('s', 'SUN')
    d.energy, d.angle, d.color = power, math.radians(angle), srgb(color)[:3]
    o = bpy.data.objects.new('s', d)
    o.rotation_euler = [math.radians(a) for a in rot]
    bpy.context.collection.objects.link(o)


def world(color, strength):
    w = bpy.data.worlds.new('w')
    w.use_nodes = True
    w.node_tree.nodes['Background'].inputs[0].default_value = srgb(color)
    w.node_tree.nodes['Background'].inputs[1].default_value = strength
    bpy.context.scene.world = w


def camera(loc, target, lens=28, shift_y=0, ortho=None):
    d = bpy.data.cameras.new('c')
    d.lens, d.shift_y = lens, shift_y
    if ortho:
        d.type, d.ortho_scale = 'ORTHO', ortho
    o = bpy.data.objects.new('c', d)
    o.location = loc
    o.rotation_euler = (Vector(target) - Vector(loc)).to_track_quat('-Z', 'Y').to_euler()
    bpy.context.collection.objects.link(o)
    bpy.context.scene.camera = o


def render(path):
    bpy.context.scene.render.filepath = path
    bpy.ops.render.render(write_still=True)
