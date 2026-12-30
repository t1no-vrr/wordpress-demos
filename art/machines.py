"""Warehouse machines, own invented shapes. Side view: x is the travel direction (forks at +x), y is width."""
import sys, os
sys.path.insert(0, os.path.dirname(__file__))
from lib import *

RED, GREY, DARK = '#b3140f', '#d5d7d8', '#2a2d30'


def M():
    return dict(
        body=mat('body', RED, .32, 0, .4), dark=mat('dark', DARK, .5), black=mat('black', '#131415', .55),
        rub=mat('rub', '#1b1b1c', .8), steel=mat('steel', '#b9bcbf', .28, 1), grey=mat('grey', GREY, .4),
        pu=mat('pu', '#d8a33a', .5), fork=mat('fork', '#2b2d2f', .42, .5), glass=mat('disp', '#7fd1a6', .3, emit=.9),
        lamp=mat('lamp', '#fff2d0', .2, emit=1.2), chain=mat('chain', '#55585b', .4, .8))


def wheel(x, y, r, w, tyre, hub):
    rod((x, y - w / 2, r), (x, y + w / 2, r), r, tyre, 64, r * .08)
    rod((x, y - w / 2 - .006, r), (x, y + w / 2 + .006, r), r * .56, hub, 48, .006)
    rod((x, y - w / 2 - .014, r), (x, y + w / 2 + .014, r), r * .2, tyre, 24, .004)


def tiller(x, y, z, m, back=.55, up=.8, head='hand'):
    """Steering arm with a handle."""
    top = (x - back, y, z + up)
    rod((x, y, z), top, .021, m['dark'])
    a, b = top[0], top[2]
    if head == 'hand':
        pipe([(a, y, b), (a - .01, y - .06, b + .03), (a - .03, y - .16, b + .06), (a - .07, y - .17, b + .16), (a - .09, y - .1, b + .22), (a - .09, y + .1, b + .22), (a - .07, y + .17, b + .16), (a - .03, y + .16, b + .06), (a - .01, y + .06, b + .03), (a, y, b)], .015, m['black'])
        rod((a - .05, y, b + .02), (a - .085, y, b + .12), .006, m['steel'], 12)
    else:
        o = box(a - .13, y - .07, b - .02, .17, .14, .12, m['black'], .02)
        for s in (-1, 1):
            pipe([(a - .05, y + s * .05, b + .03), (a - .05, y + s * .15, b + .05), (a - .05, y + s * .19, b + .06)], .017, m['black'])
            rod((a - .05, y + s * .2, b + .02), (a - .05, y + s * .2, b + .11), .024, m['grey'], 24, .004)
        box(a - .08, y - .035, b + .1, .07, .07, .004, m['glass'], .001)
        rod((a - .15, y, b + .03), (a - .11, y, b + .05), .03, m['body'], 24, .005)


def forks(x, l, w, z, m, h=.055, fw=.16):
    """Pallet truck forks with tapered tips."""
    for s in (-1, 1):
        y = s * (w / 2 - fw / 2) - fw / 2
        prism([(x, z), (x + l * .9, z), (x + l, z + .018), (x + l, z + h - .012), (x + l - .03, z + h), (x, z + h)], y, fw, m['body'] if m.get('fr') else m['fork'], .008)
        for k in (.1, .17):
            rod((x + l - k - .05, s * (w / 2 - fw / 2) - .035, .037), (x + l - k - .05, s * (w / 2 - fw / 2) + .035, .037), .037, m['pu'], 32, .005)


def pallet(l=1.15, scale=False, low=False):
    m = M(); m['fr'] = True
    z = .035 if low else .085
    forks(.12, l, .55, z, m, .035 if low else .055)
    prism([(-.02, z), (.16, z), (.16, z + .09), (.07, z + .36), (-.02, z + .36)], -.27, .54, m['body'], .012)
    if scale:
        box(-.03, -.14, z + .36, .1, .28, .17, m['grey'], .015)
        box(-.034, -.1, z + .43, .006, .2, .07, m['glass'], .002)
        prism([(-.036, z + .38), (-.03, z + .38), (-.03, z + .52), (-.036, z + .52)], -.12, .24, m['dark'], 0)
        box(-.042, -.09, z + .44, .006, .18, .06, m['glass'], .001)
    rod((-.12, 0, .1), (-.12, 0, .42), .045, m['dark'], 40, .006)
    rod((-.12, 0, .3), (-.12, 0, .5), .026, m['steel'], 32)
    box(-.16, -.09, .13, .2, .18, .09, m['dark'], .015)
    for s in (-1, 1):
        rod((-.12, s * .07, .09), (-.12, s * .12, .09), .09, m['rub'], 48, .01)
        rod((-.12, s * .066, .09), (-.12, s * .124, .09), .05, m['pu'], 32, .003)
    tiller(-.13, 0, .33, m, .42, .78)
    return (.35, 0, .52), 2.0


def epallet():
    m = M()
    forks(.1, 1.15, .55, .085, m)
    prism([(-.42, .06), (.12, .06), (.12, .62), (.05, .7), (-.2, .7), (-.36, .52), (-.42, .3)], -.34, .68, m['body'], .035)
    prism([(-.43, .05), (.13, .05), (.13, .17), (-.43, .17)], -.345, .69, m['dark'], .02)
    box(-.12, -.27, .69, .2, .54, .035, m['dark'], .012)
    box(-.06, -.05, .723, .06, .1, .004, m['glass'], .001)
    rod((-.22, -.1, .1), (-.22, .1, .1), .1, m['rub'], 48, .01)
    for s in (-1, 1):
        rod((-.2, s * .27, .05), (-.2, s * .33, .05), .05, m['pu'], 32, .005)
    tiller(-.3, 0, .5, m, .42, .72, 'power')
    return (.28, 0, .52), 2.1


def mast(x, h, w, m, stage=2, lift=.12, forklen=1.15, z0=.06, fz=None):
    """Lifting mast with carriage and L forks."""
    t = .055
    for i in range(stage):
        o = i * (t + .012)
        hh = h - i * .02
        for s in (-1, 1):
            box(x + i * .03, s * (w / 2 - o) - t / 2, z0, .1, t, hh, m['fork'], .004)
        box(x + i * .03, -(w / 2 - o), z0 + hh - .09, .07, w - 2 * o, .08, m['fork'], .004)
    box(x, -w / 2, z0 + .02, .07, w, .1, m['fork'], .004)
    for s in (-1, 1):
        rod((x + .03, s * .07, z0), (x + .03, s * .07, z0 + h * .93), .025, m['steel'], 24)
        box(x + .075, s * .13 - .012, z0 + .1, .008, .024, h * .85, m['chain'], 0)
    cx, cz = x + .13, lift
    for z in (cz + .08, cz + .4):
        box(cx, -w / 2 + .02, z, .045, w - .04, .09, m['fork'], .004)
    for s in (-1, 1):
        box(cx - .02, s * .17 - .02, cz + .08, .02, .04, .4, m['fork'], .002)
    for s in (-1, 1):
        y = s * .2 - .055
        prism([(cx + .045, cz), (cx + .045 + forklen, cz), (cx + .045 + forklen, cz + .012), (cx + .045 + .12, cz + .042), (cx + .088, cz + .05), (cx + .088, cz + .52), (cx + .045, cz + .52)], y, .11, m['fork'], .004)


def stacker(power):
    m = M()
    lift = .55 if power else .3
    mast(.06, 1.85, .62, m, 2, lift, 1.0)
    for s in (-1, 1):
        prism([(.1, .05), (1.2, .05), (1.25, .08), (1.2, .11), (.1, .13)], s * .24 - .06, .12, m['body'], .01)
        rod((1.12, s * .24 - .03, .045), (1.12, s * .24 + .03, .045), .045, m['pu'], 32, .005)
    # guard
    for z in (.95, 1.2, 1.45):
        rod((.05, -.27, z), (.05, .27, z), .006, m['chain'], 10)
    if power:
        prism([(-.52, .06), (.07, .06), (.07, .82), (-.05, .88), (-.3, .88), (-.46, .66), (-.52, .3)], -.4, .8, m['body'], .035)
        prism([(-.53, .05), (.08, .05), (.08, .17), (-.53, .17)], -.405, .81, m['dark'], .02)
        box(-.22, -.3, .87, .2, .6, .035, m['dark'], .012)
        box(-.16, -.05, .903, .07, .1, .004, m['glass'], .001)
        tiller(-.38, .14, .62, m, .36, .62, 'power')
        for s in (-1, 1):
            rod((-.3, s * .3 - .03, .07), (-.3, s * .3 + .03, .07), .07, m['rub'], 40, .008)
    else:
        box(-.06, -.3, .06, .14, .6, .12, m['body'], .01)
        rod((-.06, 0, .14), (-.06, 0, .62), .05, m['dark'], 40, .006)
        for s in (-1, 1):
            box(-.3, s * .29 - .02, .13, .3, .04, .05, m['body'], .006)
            rod((-.27, s * .29 - .022, .075), (-.27, s * .29 + .022, .075), .075, m['rub'], 40, .008)
            pipe([(0, s * .27, .95), (-.13, s * .27, .97), (-.15, s * .27, 1.1), (-.13, s * .27, 1.23), (0, s * .27, 1.25)], .014, m['black'])
        tiller(-.08, 0, .5, m, .34, .52)
    return (.3, 0, .98), 3.1


def seat(x, y, z, m):
    prism([(x, z), (x + .48, z), (x + .5, z + .12), (x + .06, z + .12)], y - .24, .48, m['black'], .035)
    prism([(x - .1, z + .52), (x - .02, z + .55), (x + .12, z + .08), (x, z + .04)], y - .23, .46, m['black'], .035)


def forklift(kind):
    m = M()
    if kind == 'gas': m['body'] = mat('b2', '#d6d8d9', .35, 0, .3)
    r = .33
    for s in (-1, 1):
        wheel(1.02, s * .47, r, .22, m['rub'], m['grey'])
        wheel(-.42, s * .44, .26, .18, m['rub'], m['grey'])
    # chassis
    prism([(-.12, .2), (.72, .2), (.8, .34), (.8, .5), (.5, .5), (.5, .52), (-.12, .62)], -.5, 1.0, m['dark'], .02)
    prism([(.62, .5), (.72, .66), (.9, .74), (1.2, .74), (1.28, .68), (1.28, .8), (1.2, .84), (.86, .84), (.66, .76), (.5, .56)], -.58, 1.16, m['dark'], .015)
    # seat deck and counterweight
    prism([(-.5, .6), (.32, .6), (.36, .95), (.3, 1.02), (-.6, 1.02)], -.5, 1.0, m['body'], .04)
    prism([(-.95, .34), (-.82, .22), (-.74, .22), (-.7, .5), (-.55, .62), (-.3, .62), (-.3, 1.0), (-.62, 1.07), (-.84, 1.04), (-.95, .9)], -.53, 1.06, m['body'], .06)
    prism([(-.955, .52), (-.9, .52), (-.9, .72), (-.955, .72)], -.3, .6, m['dark'], .01)
    prism([(1.12, .74), (1.24, .74), (1.24, 1.12), (1.16, 1.2), (1.06, 1.2)], -.48, .96, m['dark'], .025)
    # steering
    rod((1.1, .05, 1.1), (.86, .05, 1.28), .02, m['black'])
    bpy.ops.mesh.primitive_torus_add(major_radius=.17, minor_radius=.014, major_segments=64, location=(.85, .05, 1.29), rotation=(0, -.92, 0))
    bpy.context.object.data.materials.append(m['black'])
    seat(.0, 0, 1.03, m)
    # overhead guard
    for s in (-1, 1):
        y = s * .47
        pipe([(1.2, y, .8), (1.12, y, 1.3), (.95, y, 2.04), (.9, y, 2.12), (.8, y, 2.14)], .028, m['dark'], False)
        pipe([(-.6, y, 1.0), (-.52, y, 1.6), (-.36, y, 2.06), (-.3, y, 2.12), (-.2, y, 2.14)], .028, m['dark'], False)
        rod((.82, y, 2.14), (-.24, y, 2.14), .028, m['dark'])
    for i in range(8):
        x = -.2 + i * .14
        box(x, -.47, 2.13, .028, .94, .03, m['dark'], .004)
    for s in (-1, 1):
        rod((1.08, s * .4, 1.92), (1.16, s * .4, 1.92), .065, m['black'], 40, .01)
        rod((1.155, s * .4, 1.92), (1.165, s * .4, 1.92), .054, m['lamp'], 40)
        box(-.6, s * .4 - .035, 1.35, .05, .07, .16, mat('rl', '#e2572b', .3, emit=.4), .008)
    if kind == 'gas':
        rod((-.72, -.34, 1.24), (-.72, .34, 1.24), .155, m['steel'], 48, .05)
        for y in (-.18, .18):
            rod((-.72, y - .02, 1.24), (-.72, y + .02, 1.24), .16, m['dark'], 48, .004)
        box(-.86, -.3, 1.05, .28, .6, .05, m['dark'], .008)
    if kind == 'diesel':
        rod((-.72, .38, 1.0), (-.72, .38, 1.95), .03, m['steel'], 24)
        box(-.5, -.505, .7, .5, .01, .03, m['dark'], .003); box(-.5, -.505, .77, .5, .01, .03, m['dark'], .003); box(-.5, -.505, .84, .5, .01, .03, m['dark'], .003)
    mast(1.4, 2.0, .82, m, 2, .28, 1.1, .1)
    for s in (-1, 1):
        rod((1.2, s * .36, .66), (1.43, s * .36, 1.05), .03, m['steel'], 24)
    box(1.62, -.45, 1.15, .03, .9, .03, m['fork'], .003)
    for i in range(7):
        box(1.62, -.45 + i * .145, .66, .025, .03, .5, m['fork'], .003)
    return (.82, 0, 1.08), 4.5


def reach():
    m = M()
    prism([(-.95, .1), (.18, .1), (.18, 1.0), (.0, 1.12), (-.28, 1.12), (-.34, .62), (-.78, .62), (-.95, .72)], -.6, 1.2, m['body'], .04)
    prism([(-.96, .08), (.19, .08), (.19, .24), (-.96, .24)], -.605, 1.21, m['dark'], .02)
    prism([(-.95, .62), (-.82, .62), (-.82, 1.36), (-.95, 1.3)], -.6, 1.2, m['body'], .035)
    for s in (-1, 1):
        prism([(.1, .1), (1.5, .1), (1.56, .16), (1.5, .27), (.1, .3)], s * .56 - .07, .14, m['body'], .012)
        rod((1.4, s * .56 - .06, .14), (1.4, s * .56 + .06, .14), .14, m['pu'], 48, .008)
    rod((-.6, -.12, .17), (-.6, .12, .17), .17, m['rub'], 48, .012)
    seat(-.74, .1, .62, m)
    rod((-.12, .2, 1.1), (-.18, .2, 1.24), .014, m['black'], 16); rod((-.2, .2, 1.24), (-.18, .2, 1.27), .12, m['black'], 48, .008)
    for i in range(4): rod((-.06, -.15 - i * .07, 1.1), (-.1, -.15 - i * .07, 1.21), .009, m['black'], 12)
    box(-.05, -.02, 1.11, .08, .14, .1, m['glass'], .004)
    for s in (-1, 1):
        y = s * .54
        rod((.1, y, 1.0), (.06, y, 2.18), .028, m['dark']); rod((-.88, y, 1.3), (-.8, y, 2.18), .028, m['dark'])
        rod((.06, y, 2.18), (-.8, y, 2.18), .028, m['dark'])
    for i in range(7): box(-.8 + i * .14, -.54, 2.17, .028, 1.08, .03, m['dark'], .004)
    mast(.42, 2.45, .78, m, 3, .75, 1.05, .12)
    box(.19, -.3, .25, .26, .6, .2, m['dark'], .01)
    return (.42, 0, 1.18), 4.7


def table():
    m = M()
    box(-.5, -.3, .1, 1.0, .6, .055, m['dark'], .008)
    a, b = .2, .82
    for s in (-1, 1):
        for p, q, d in ((( -.4, a), (.4, b), .0), ((.4, a), (-.4, b), .045)):
            y = s * (.24 - d)
            dx, dz = q[0] - p[0], q[1] - p[1]
            l = math.hypot(dx, dz); nx, nz = -dz / l * .03, dx / l * .03
            prism([(p[0] + nx, p[1] + nz), (q[0] + nx, q[1] + nz), (q[0] - nx, q[1] - nz), (p[0] - nx, p[1] - nz)], y - .012, .024, m['grey'], .006)
        rod((0, s * .16, .51), (0, s * .265, .51), .025, m['steel'], 24, .004)
        rod((-.4, s * .16, a), (-.4, s * .265, a), .02, m['steel'], 24)
        rod((.4, s * .16, a), (.4, s * .265, a), .02, m['steel'], 24)
    rod((-.18, 0, .2), (.1, 0, .6), .035, m['dark'], 32); rod((.05, 0, .53), (.2, 0, .74), .02, m['steel'], 24)
    box(-.52, -.31, .83, 1.04, .62, .055, m['body'], .01)
    for x, t in ((-.38, 'rub'), (.38, 'rub')):
        for s in (-1, 1):
            rod((x, s * .27 - .02, .06), (x, s * .27 + .02, .06), .06, m[t], 40, .008)
            rod((x, s * .27 - .022, .06), (x, s * .27 + .022, .06), .03, m['grey'], 24)
    pipe([(-.5, -.24, .14), (-.62, -.24, .5), (-.72, -.24, .98), (-.74, -.2, 1.02), (-.74, .2, 1.02), (-.72, .24, .98), (-.62, .24, .5), (-.5, .24, .14)], .017, m['black'], False)
    box(-.68, -.05, .2, .16, .1, .025, m['black'], .006)
    return (-.08, 0, .53), 2.05


SHOTS = {
    'pallet': lambda: pallet(), 'pallet-long': lambda: pallet(1.6), 'pallet-scale': lambda: pallet(1.15, True), 'pallet-low': lambda: pallet(1.1, False, True),
    'epallet': epallet, 'stacker': lambda: stacker(False), 'stacker-e': lambda: stacker(True),
    'forklift-e': lambda: forklift('electric'), 'forklift-gas': lambda: forklift('gas'), 'forklift-diesel': lambda: forklift('diesel'),
    'reach': reach, 'table': table}

if __name__ == '__main__':
    W, HH, S = (int(a) for a in sys.argv[1:4])
    out = sys.argv[4]
    for n in (sys.argv[5:] or SHOTS):
        reset(W, HH, S, True)
        world('#ffffff', .5)
        c, size = SHOTS[n]()
        if n == 'pallet-long': c, size = (.55, 0, .5), 2.4
        floor = box(-15, -15, -.02, 30, 30, .02, mat('fl', '#ffffff', .9), 0)
        floor.is_shadow_catcher = True
        k = size / 2
        area((c[0] + 1.6 * k, -2.6 * k, 2.6 * k), c, 2.2 * k, 95 * k * k)
        area((c[0] - 2.6 * k, -1.2 * k, 1.6 * k), c, 1.6 * k, 34 * k * k)
        area((c[0] + .6 * k, 2.2 * k, 2.4 * k), c, 1.6 * k, 60 * k * k)
        v = Vector((.62, -1, .42)).normalized() * 12
        camera(Vector(c) + v, c, 50, ortho=size)
        bpy.context.scene.view_settings.exposure = 0
        render(f'{out}/{n}.png')
