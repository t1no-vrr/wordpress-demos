"""Six invented kitchens. Back wall is y=0, the room goes towards -y."""
import sys, os
sys.path.insert(0, os.path.dirname(__file__))
from lib import *

H = 2.75


def room(w, d, wall, floor, window=None, left=True):
    """window = (y0, y1, z0, z1) on the left wall."""
    box(-.2, -d, -.1, w + .4, d + .2, .1, floor, 0)
    box(-.2, 0, 0, w + .4, .2, H, wall, 0)
    box(w, -d, 0, .2, d, H, wall, 0)
    box(-.2, -d, H, w + .4, d + .2, .1, mat('ceil', '#f4f3ef', .9), 0)
    if window:
        y0, y1, z0, z1 = window
        fr = mat('frame', '#f2f2ee', .4)
        box(-.2, -d, 0, .2, d + y0, H, wall, 0)
        box(-.2, y1, 0, .2, -y1, H, wall, 0)
        box(-.2, y0, 0, .2, y1 - y0, z0, wall, 0)
        box(-.2, y0, z1, .2, y1 - y0, H - z1, wall, 0)
        t = .05
        for a, b in ((y0, y0 + t), (y1 - t, y1), ((y0 + y1) / 2 - t / 2, (y0 + y1) / 2 + t / 2)):
            box(-.14, a, z0 + t, .06, b - a, z1 - z0 - 2 * t, fr)
        box(-.14, y0, z0, .06, y1 - y0, t, fr)
        box(-.14, y0, z1 - t, .06, y1 - y0, t, fr)
        box(-.05, y0 - .03, z0 - .03, .12, y1 - y0 + .06, .03, fr, .004)
        box(-1.6, y0 - 1.5, z0 - 1.2, .01, y1 - y0 + 3, z1 - z0 + 2.4, mat('sky', '#dfeaf2', 1, emit=1.6), 0)
        area((-.9, (y0 + y1) / 2, (z0 + z1) / 2), (3, (y0 + y1) / 2 - .3, .8), y1 - y0, 170, '#e6f0ff', z1 - z0)
    else:
        box(-.2, -d, 0, .2, d, H, wall, 0)


def handle(x, y, z, l, m, vertical=False):
    if vertical:
        rod((x, y - .028, z), (x, y - .028, z + l), .005, m, 16)
        for k in (.02, l - .02):
            rod((x, y, z + k), (x, y - .028, z + k), .004, m, 12)
    else:
        rod((x, y - .028, z), (x + l, y - .028, z), .005, m, 16)
        for k in (.02, l - .02):
            rod((x + k, y, z), (x + k, y - .028, z), .004, m, 12)


def shaker(x, y, z, w, h, m):
    """Framed front."""
    f = .065
    box(x, y, z, w, .012, h, m, .001)
    for a in ((x, z, f, h), (x + w - f, z, f, h), (x + f, z, w - 2 * f, f), (x + f, z + h - f, w - 2 * f, f)):
        box(a[0], y - .009, a[1], a[2], .009, a[3], m, .002)


def front(x, y, z, w, h, m, style, hm, drawer=False, up=False):
    g = .0018
    x, z, w, h = x + g, z + g, w - 2 * g, h - 2 * g
    if style == 'shaker' and h > .2:
        shaker(x, y - .02, z, w, h, m)
        yy = y - .029
    else:
        box(x, y - .02, z, w, .02, h, m, .0015)
        yy = y - .02
    if hm is None:
        return
    if drawer:
        l = min(.24, w * .5)
        handle(x + w / 2 - l / 2, yy, z + h - .05, l, hm)
    else:
        handle(x + w - .04, yy, z + .05 if up else z + h - .25, .2, hm, True)


def base(x, widths, m, top, style, hm, depth=.6, plinth=None, y=0, topx=(0, 0)):
    """Run of base units. Letters: d door, r three drawers, o oven, 2 two doors."""
    dark = mat('gap', '#1a1a1a', .8)
    total = sum(w for w, _ in widths)
    box(x, y - depth + .06, 0, total, .02, .1, plinth or dark, 0)
    box(x, y - depth, .1, total, depth, .755, m, 0)
    cx = x
    for w, k in widths:
        if k == 'd':
            front(cx, y - depth, .1, w, .75, m, style, hm)
        elif k == '2':
            front(cx, y - depth, .1, w / 2, .75, m, style, hm)
            front(cx + w / 2, y - depth, .1, w / 2, .75, m, style, hm)
        elif k == 'r':
            for z, h in ((.1, .3), (.4, .3), (.7, .15)):
                front(cx, y - depth, z, w, h, m, style, hm, True)
        elif k == 'o':
            oven(cx, y - depth, .16, w)
            front(cx, y - depth, .1, w, .06, m, 'flat', None)
            front(cx, y - depth, .76, w, .09, m, 'flat', None)
        cx += w
    box(x - topx[0], y - depth - .035, .86, total + topx[0] + topx[1], depth + .035, .04, top, .003)


def oven(x, y, z, w):
    g = mat('ovenglass', '#0b0c0e', .06, 0, .5)
    s = mat('ovensteel', '#8d9094', .3, 1)
    box(x + .002, y - .022, z, w - .004, .022, .595, g, .002)
    rod((x + .06, y - .06, z + .47), (x + w - .06, y - .06, z + .47), .008, s, 20)
    for k in (.08, w - .08):
        rod((x + k, y - .02, z + .47), (x + k, y - .06, z + .47), .006, s, 12)
    box(x + w / 2 - .06, y - .0235, z + .535, .12, .002, .03, mat('disp', '#9fd0ff', .3, emit=.6), 0)


def hob(x, y, w=.58):
    box(x, y, .9, w, .5, .006, mat('hob', '#08090a', .05, 0, .6), .003)


def sink(x, y, m):
    dark = mat('sinkin', '#3b3d40', .35, .8)
    box(x, y, .8995, .5, .38, .0015, dark, 0)
    pts = [(x + .25, y + .43, .9), (x + .25, y + .43, 1.12), (x + .25, y + .43, 1.24), (x + .25, y + .33, 1.26), (x + .25, y + .24, 1.24), (x + .25, y + .24, 1.16)]
    pipe(pts, .011, m)
    rod((x + .25, y + .43, .9), (x + .25, y + .43, .94), .02, m)
    rod((x + .27, y + .43, .97), (x + .33, y + .43, .99), .006, m, 12)


def upper(x, widths, m, style, hm, z=1.45, h=.8, depth=.34, y=0):
    dark = mat('gapu', '#222222', .8)
    total = sum(widths)
    box(x, y - depth, z, total, depth, h, m, 0)
    box(x, y - depth, z - .0, total, depth, .004, m, 0)
    cx = x
    for w in widths:
        front(cx, y - depth, z, w, h, m, style, hm, up=True)
        cx += w


def shelf(x, z, w, m, d=.24, t=.035):
    box(x, -d, z, w, d, t, m, .003)


def tall(x, w, m, style, hm, h=2.3, depth=.62, y=0, split=1.35):
    box(x, y - depth, .1, w, depth, h - .1, m, 0)
    box(x, y - depth + .06, 0, w, .02, .1, mat('pl', '#1c1c1c', .8), 0)
    front(x, y - depth, .1, w, split - .1, m, style, hm)
    front(x, y - depth, split, w, h - split, m, style, hm, up=True)


def dishes(x, y, z, seed=0):
    c = [mat('c1', '#efece4', .35), mat('c2', '#6f8a86', .4), mat('c3', '#d9a441', .4), mat('c4', '#2f3a45', .4)]
    k = seed
    for i in range(4):
        lathe([(.02, 0), (.055, .002), (.095, .02)], x, y, z + i * .012, c[0])
    lathe([(.03, 0), (.045, .01), (.048, .09)], x + .2, y, z, c[(1 + k) % 4])
    lathe([(.03, 0), (.045, .01), (.048, .09)], x + .31, y + .02, z, c[0])
    lathe([(.04, 0), (.07, .05), (.06, .14), (.025, .2), (.028, .24)], x + .47, y, z, c[(2 + k) % 4])


def bowl(x, y, z, fruit='#d98b2b'):
    lathe([(.05, 0), (.09, .015), (.15, .07), (.16, .09)], x, y, z, mat('bowl', '#e9e6de', .4))
    f = mat('fruit', fruit, .45)
    for a, b, h in ((-.05, -.03, .08), (.05, -.04, .08), (0, .05, .08), (0, 0, .13)):
        bpy.ops.mesh.primitive_uv_sphere_add(radius=.042, location=(x + a, y + b, z + h))
        o = bpy.context.object
        o.data.materials.append(f)
        for p in o.data.polygons:
            p.use_smooth = True


def branch(x, y, z, seed=1):
    """Vase with leafy stems."""
    import random
    R = random.Random(seed)
    lathe([(.04, 0), (.075, .06), (.07, .16), (.035, .23), (.04, .26)], x, y, z, mat('vase', '#dfe3dd', .3))
    g = mat('leaf', '#4d6b3c', .55)
    st = mat('stem', '#5b4a35', .7)
    for _ in range(7):
        a, l = R.uniform(0, 6.28), R.uniform(.28, .5)
        dx, dy = math.cos(a) * l * .45, math.sin(a) * l * .45
        top = (x + dx, y + dy, z + .24 + l * .8)
        pipe([(x, y, z + .2), (x + dx * .3, y + dy * .3, z + .24 + l * .5), top], .0025, st)
        for i in range(9):
            t = .35 + i * .075
            px, py, pz = x + dx * t ** 1.5, y + dy * t ** 1.5, z + .22 + l * .8 * t
            bpy.ops.mesh.primitive_plane_add(size=1, location=(px + R.uniform(-.03, .03), py + R.uniform(-.03, .03), pz + R.uniform(-.01, .02)))
            o = bpy.context.object
            o.scale = (.018, .042, 1)
            o.rotation_euler = (R.uniform(-1, 1), R.uniform(-1, 1), R.uniform(0, 6.28))
            o.data.materials.append(g)


def board(x, z, m):
    o = box(x, -.05, z, .26, .018, .38, m, .006)
    return o


def pendant(x, y, z, m, r=.14):
    rod((x, y, z + .16), (x, y, H), .003, m, 8)
    lathe([(r, 0), (r * .92, .07), (r * .45, .15), (.02, .17)], x, y, z, m)
    bpy.ops.mesh.primitive_uv_sphere_add(radius=.04, location=(x, y, z + .05))
    bpy.context.object.data.materials.append(mat('bulb', '#ffd9a0', .5, emit=14))


def island(x, y, w, d, m, top, style, hm, stools=None):
    box(x, y, .1, w, d, .76, m, .002)
    box(x + .04, y + .04, 0, w - .08, d - .08, .1, mat('ip', '#1b1b1b', .8), 0)
    n = max(2, round(w / .6))
    for i in range(n):
        front(x + i * w / n, y, .1, w / n, .75, m, style, None)
    box(x - .03, y - .28, .86, w + .06, d + .31, .045, top, .004)
    if stools:
        seat, leg = stools
        for i in range(max(2, int(w / .75))):
            sx = x + .45 + i * .72
            sy = y - .36
            rod((sx, sy, .62), (sx, sy, .655), .17, seat, 48, .008)
            for a in (.785, 2.356, 3.927, 5.498):
                rod((sx + .1 * math.cos(a), sy + .1 * math.sin(a), .62), (sx + .19 * math.cos(a), sy + .19 * math.sin(a), 0), .011, leg, 12)
            for a in (.785, 2.356, 3.927, 5.498):
                b = a + 1.571
                rod((sx + .161 * math.cos(a), sy + .161 * math.sin(a), .2), (sx + .161 * math.cos(b), sy + .161 * math.sin(b), .2), .007, leg, 10)


def oakfloor():
    m = wood('floor', '#b98f61', '#8d6640', 'x', .8, .4)
    n, l = m.node_tree.nodes, m.node_tree.links
    co = n.new('ShaderNodeTexCoord')
    b = n.new('ShaderNodeTexBrick')
    b.inputs['Scale'].default_value = 1
    b.inputs['Brick Width'].default_value = 1.5
    b.inputs['Row Height'].default_value = .16
    b.inputs['Mortar Size'].default_value = .0018
    b.inputs['Color1'].default_value = (1, 1, 1, 1)
    b.inputs['Color2'].default_value = (.72, .72, .72, 1)
    b.inputs['Mortar'].default_value = (.2, .2, .2, 1)
    mx = n.new('ShaderNodeMix')
    mx.data_type, mx.blend_type = 'RGBA', 'MULTIPLY'
    mx.inputs[0].default_value = 1
    src = n['Principled BSDF'].inputs['Base Color'].links[0].from_socket
    l.new(co.outputs['Object'], b.inputs['Vector'])
    l.new(src, mx.inputs[6])
    l.new(b.outputs['Color'], mx.inputs[7])
    l.new(mx.outputs[2], n['Principled BSDF'].inputs['Base Color'])
    return m


STEEL = lambda: mat('steel', '#c9ccd0', .22, 1)
BRASS = lambda: mat('brass', '#c39a4a', .28, 1)
BLACK = lambda: mat('blk', '#17181a', .45, .3)


def k1():
    """Dark green, oak and brass. Straight run with an island."""
    g, oak, br = mat('g', '#274a3f', .42), wood('oak', '#c9a06c', '#9c7142'), BRASS()
    top = stone('t', '#eceae4', '#b9b3a6', 1.1, .2, .03)
    room(4.6, 5.2, mat('w', '#e7e8e2', .9), oakfloor(), (-3.4, -1.3, .9, 2.4))
    tall(3.4, .6, g, 'flat', br); tall(4.0, .6, g, 'flat', br)
    base(0, [(.6, 'r'), (.8, '2'), (.6, 'o'), (.8, 'r'), (.6, 'd')], g, top, 'flat', br)
    box(0, -.012, .9, 3.4, .012, .62, tiles('ti', '#dfe5dc', '#b8beb4', .075, .15, .12, 0), 0)
    shelf(.25, 1.55, 2.9, oak); shelf(.25, 1.95, 2.9, oak)
    for i, x in enumerate((.45, 1.35, 2.35)): dishes(x, -.12, 1.585, i)
    dishes(.8, -.12, 1.985, 1); dishes(2.0, -.12, 1.985, 2)
    sink(.68, -.5, br); hob(1.41, -.55); board(2.2, .9, oak); branch(3.1, -.25, .9)
    island(1.1, -2.65, 2.2, .8, oak, top, 'flat', None, (oak, br))
    bowl(2.6, -2.35, .905)
    for x in (1.65, 2.75): pendant(x, -2.35, 1.72, br)
    camera((3.35, -5.0, 1.5), (1.95, -.4, 1.12), 25)


def k2():
    """White framed fronts, blue tiles."""
    w, oak, s = mat('wf', '#f0efea', .4), wood('oak', '#d3ad79', '#ab7f4d', 'x'), STEEL()
    room(3.9, 4.6, mat('w', '#eef0ef', .9), tiles_floor('#c9ccc9', '#8f938f'), (-3.2, -1.1, .95, 2.4))
    base(0, [(.6, 'd'), (.8, '2'), (.45, 'r'), (.6, 'o'), (.6, 'r'), (.85, '2')], w, oak, 'shaker', s)
    box(0, -.012, .9, 3.9, .012, .6, tiles('ti', '#4f7fa3', '#dfe6ea', .1, .1, .1, 0), 0)
    upper(0, [.45, .45, .45, .45], w, 'shaker', s, 1.5, .85)
    upper(2.5, [.45, .47, .47], w, 'shaker', s, 1.5, .85)
    box(1.86, -.4, 1.62, .58, .4, .1, s, .004); box(2.0, -.32, 1.72, .3, .3, 1.03, s, .003)
    sink(.72, -.5, s); hob(1.86, -.55); board(3.0, .9, wood('b2', '#a87545', '#7d5128')); bowl(3.45, -.32, .9, '#c9452f'); branch(.3, -.25, .9, 4)
    camera((2.7, -4.2, 1.45), (1.75, -.3, 1.12), 24)


def k3():
    """Walnut and black, small studio, tall units."""
    wal, bl = wood('wal', '#7d5233', '#4d2f1c'), mat('bf', '#1d1f21', .55)
    top = stone('t', '#26282a', '#77736b', 1.5, .25, .02)
    room(4.0, 4.6, mat('w', '#cfcdc8', .9), oakfloor(), (-3.4, -1.4, .3, 2.45))
    tall(0, .6, wal, 'flat', None); tall(.6, .6, wal, 'flat', None)
    base(1.2, [(.8, 'r'), (.6, 'o'), (.8, '2'), (.6, 'd')], bl, top, 'flat', None)
    box(1.2, -.02, .9, 2.8, .02, .6, top, 0)
    upper(1.2, [.7, .7, .7, .7], wal, 'flat', None, 1.5, .8)
    box(1.2, -.3, 1.492, 2.8, .02, .008, mat('led', '#ffd7a1', .5, emit=16), 0)
    sink(2.7, -.5, BLACK()); hob(2.01, -.55); dishes(3.4, -.25, .9, 1); board(1.3, .9, wal)
    camera((3.35, -4.1, 1.4), (1.8, -.3, 1.15), 24)


def k4():
    """Mustard and birch plywood, corner kitchen for a family flat."""
    y, bi = mat('y', '#d9a62e', .45), wood('bi', '#e3cda4', '#cdb081', 'x')
    room(3.7, 4.6, mat('w', '#f1f1ec', .9), tiles_floor('#7f8c8a', '#5d6866'), (-3.0, -.95, .95, 2.35))
    bw = wood('biv', '#e3cda4', '#cdb081')
    base(0, [(.6, 'd'), (.8, '2'), (.6, 'r'), (.6, 'o'), (.5, 'r')], bw, bi, 'flat', BLACK())
    tall(3.1, .6, y, 'flat', BLACK())
    upper(1.0, [.5, .5, .55, .55], y, 'flat', BLACK(), 1.5, .7)
    box(0, -.012, .9, 3.1, .012, .6, tiles('ti', '#f4f4f0', '#a9adab', .2, .1, .1), 0)
    shelf(.1, 1.62, .85, bi); dishes(.25, -.12, 1.655, 3)
    sink(.7, -.5, BLACK()); hob(2.01, -.55); branch(.28, -.25, .9, 7); bowl(2.85, -.3, .9, '#8fa53a')
    island(.9, -2.5, 1.5, .7, bw, bi, 'flat', None, (y, BLACK()))
    camera((3.2, -4.3, 1.55), (1.7, -.35, 1.05), 24)


def k5():
    """Dusty blue framed fronts, marble, brass."""
    b, br = mat('b', '#5f7a8c', .42), BRASS()
    top = stone('t', '#f0efec', '#9a9ea3', .9, .15, .035)
    room(4.8, 5.2, mat('w', '#e9e6df', .9), oakfloor(), (-3.6, -1.5, .4, 2.5))
    tall(0, .6, b, 'shaker', br); tall(4.2, .6, b, 'shaker', br)
    base(.6, [(.6, 'r'), (.9, '2'), (.6, 'o'), (.9, '2'), (.6, 'r')], b, top, 'shaker', br)
    box(.6, -.02, .9, 3.6, .02, 1.1, top, 0)
    shelf(.75, 1.6, 1.15, br, .2, .02); shelf(2.9, 1.6, 1.15, br, .2, .02)
    dishes(.95, -.1, 1.62); dishes(3.1, -.1, 1.62, 2)
    box(2.02, -.42, 1.72, .76, .42, .6, b, .01); box(1.99, -.45, 1.68, .82, .45, .05, br, .004)
    hob(2.11, -.55); sink(1.4, -.5, br); branch(3.7, -.25, .9, 11); bowl(3.1, -.3, .9)
    island(1.3, -2.75, 2.2, .85, b, top, 'shaker', None, (wood('st', '#8d6240', '#5f3d24'), br))
    for x in (1.8, 2.95): pendant(x, -2.4, 1.72, br, .16)
    camera((2.4, -5.05, 1.5), (2.4, -.3, 1.15), 24)


def k6():
    """Graphite with a light oak column, no handles."""
    g, oak = mat('g', '#4b5054', .5), wood('oak', '#d8b98c', '#b48f5f')
    top = mat('t', '#dcdcd7', .4)
    room(4.2, 4.8, mat('w', '#f2f1ee', .9), tiles_floor('#d6d3cc', '#a7a49c'), (-3.2, -1.2, .9, 2.4))
    base(0, [(.6, 'r'), (.8, '2'), (.6, 'r'), (.6, 'd')], g, top, 'flat', None)
    tall(2.6, .6, oak, 'flat', None)
    x = 3.2
    box(x, -.62, .1, .6, .62, 2.2, oak, 0); front(x, -.62, .1, .6, .55, oak, 'flat', None)
    oven(x, -.62, .68, .6); oven(x, -.62, 1.29, .6); front(x, -.62, 1.9, .6, .4, oak, 'flat', None)
    tall(3.8, .4, oak, 'flat', None)
    upper(0, [.65, .65, .65, .65], mat('wu', '#f0efeb', .45), 'flat', None, 1.5, .8)
    box(0, -.012, .9, 2.6, .012, .6, top, 0)
    box(0, -.3, 1.492, 2.6, .02, .008, mat('led', '#ffe2ba', .5, emit=14), 0)
    sink(.72, -.5, BLACK()); hob(1.41, -.55); bowl(2.25, -.3, .9, '#d98b2b'); branch(.3, -.25, .9, 5)
    camera((3.0, -4.35, 1.45), (1.95, -.3, 1.15), 24)


def tiles_floor(c, g):
    m = mat('fl', c, .35)
    n, l = m.node_tree.nodes, m.node_tree.links
    co = n.new('ShaderNodeTexCoord')
    b = n.new('ShaderNodeTexBrick')
    b.offset = 0
    k = srgb(c)
    b.inputs['Color1'].default_value = k
    b.inputs['Color2'].default_value = tuple(x * .93 for x in k[:3]) + (1,)
    b.inputs['Mortar'].default_value = srgb(g)
    b.inputs['Scale'].default_value = 1
    b.inputs['Mortar Size'].default_value = .003
    b.inputs['Brick Width'].default_value = b.inputs['Row Height'].default_value = .6
    l.new(co.outputs['Object'], b.inputs['Vector'])
    l.new(b.outputs['Color'], n['Principled BSDF'].inputs['Base Color'])
    return m


DETAIL = {'k1': ((2.75, -2.0, 1.45), (2.25, -.1, 1.2), 38), 'k2': ((1.35, -1.9, 1.35), (.75, -.1, 1.08), 36), 'k3': ((2.5, -1.9, 1.3), (3.0, -.1, 1.12), 36),
          'k4': ((2.1, -1.75, 1.45), (2.6, -.2, 1.05), 34), 'k5': ((3.0, -1.75, 1.5), (3.25, -.1, 1.22), 36), 'k6': ((1.4, -1.9, 1.3), (.75, -.1, 1.1), 36)}


if __name__ == '__main__':
    W, HH, S = (int(a) for a in sys.argv[1:4])
    out = sys.argv[4]
    for n in sys.argv[5:]:
        reset(W, HH, S)
        world('#dfe9f5', .55)
        globals()[n[:2]]()
        if len(n) > 2:
            camera(*DETAIL[n[:2]])
        area((2.2, -4.4, 2.6), (2.0, -.6, .8), 2.4, 55, '#fff3e2')
        bpy.context.scene.view_settings.exposure = .55
        render(f'{out}/{n}.png')
