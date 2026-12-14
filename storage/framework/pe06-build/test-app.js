(() => {
  var __create = Object.create;
  var __defProp = Object.defineProperty;
  var __getOwnPropDesc = Object.getOwnPropertyDescriptor;
  var __getOwnPropNames = Object.getOwnPropertyNames;
  var __getProtoOf = Object.getPrototypeOf;
  var __hasOwnProp = Object.prototype.hasOwnProperty;
  var __esm = (fn, res) => function __init() {
    return fn && (res = (0, fn[__getOwnPropNames(fn)[0]])(fn = 0)), res;
  };
  var __commonJS = (cb, mod) => function __require() {
    return mod || (0, cb[__getOwnPropNames(cb)[0]])((mod = { exports: {} }).exports, mod), mod.exports;
  };
  var __export = (target, all3) => {
    for (var name in all3)
      __defProp(target, name, { get: all3[name], enumerable: true });
  };
  var __copyProps = (to, from, except, desc) => {
    if (from && typeof from === "object" || typeof from === "function") {
      for (let key of __getOwnPropNames(from))
        if (!__hasOwnProp.call(to, key) && key !== except)
          __defProp(to, key, { get: () => from[key], enumerable: !(desc = __getOwnPropDesc(from, key)) || desc.enumerable });
    }
    return to;
  };
  var __toESM = (mod, isNodeMode, target) => (target = mod != null ? __create(__getProtoOf(mod)) : {}, __copyProps(
    // If the importer is in node compatibility mode or this is not an ESM
    // file that has been converted to a CommonJS file using a Babel-
    // compatible transform (i.e. "__esModule" has not been set), then set
    // "default" to the CommonJS "module.exports" for node compatibility.
    isNodeMode || !mod || !mod.__esModule ? __defProp(target, "default", { value: mod, enumerable: true }) : target,
    mod
  ));

  // node_modules/lodash-es/_freeGlobal.js
  var freeGlobal, freeGlobal_default;
  var init_freeGlobal = __esm({
    "node_modules/lodash-es/_freeGlobal.js"() {
      freeGlobal = typeof global == "object" && global && global.Object === Object && global;
      freeGlobal_default = freeGlobal;
    }
  });

  // node_modules/lodash-es/_root.js
  var freeSelf, root, root_default;
  var init_root = __esm({
    "node_modules/lodash-es/_root.js"() {
      init_freeGlobal();
      freeSelf = typeof self == "object" && self && self.Object === Object && self;
      root = freeGlobal_default || freeSelf || Function("return this")();
      root_default = root;
    }
  });

  // node_modules/lodash-es/_Symbol.js
  var Symbol2, Symbol_default;
  var init_Symbol = __esm({
    "node_modules/lodash-es/_Symbol.js"() {
      init_root();
      Symbol2 = root_default.Symbol;
      Symbol_default = Symbol2;
    }
  });

  // node_modules/lodash-es/_getRawTag.js
  function getRawTag(value) {
    var isOwn = hasOwnProperty3.call(value, symToStringTag), tag = value[symToStringTag];
    try {
      value[symToStringTag] = void 0;
      var unmasked = true;
    } catch (e) {
    }
    var result = nativeObjectToString.call(value);
    if (unmasked) {
      if (isOwn) {
        value[symToStringTag] = tag;
      } else {
        delete value[symToStringTag];
      }
    }
    return result;
  }
  var objectProto, hasOwnProperty3, nativeObjectToString, symToStringTag, getRawTag_default;
  var init_getRawTag = __esm({
    "node_modules/lodash-es/_getRawTag.js"() {
      init_Symbol();
      objectProto = Object.prototype;
      hasOwnProperty3 = objectProto.hasOwnProperty;
      nativeObjectToString = objectProto.toString;
      symToStringTag = Symbol_default ? Symbol_default.toStringTag : void 0;
      getRawTag_default = getRawTag;
    }
  });

  // node_modules/lodash-es/_objectToString.js
  function objectToString2(value) {
    return nativeObjectToString2.call(value);
  }
  var objectProto2, nativeObjectToString2, objectToString_default;
  var init_objectToString = __esm({
    "node_modules/lodash-es/_objectToString.js"() {
      objectProto2 = Object.prototype;
      nativeObjectToString2 = objectProto2.toString;
      objectToString_default = objectToString2;
    }
  });

  // node_modules/lodash-es/_baseGetTag.js
  function baseGetTag(value) {
    if (value == null) {
      return value === void 0 ? undefinedTag : nullTag;
    }
    return symToStringTag2 && symToStringTag2 in Object(value) ? getRawTag_default(value) : objectToString_default(value);
  }
  var nullTag, undefinedTag, symToStringTag2, baseGetTag_default;
  var init_baseGetTag = __esm({
    "node_modules/lodash-es/_baseGetTag.js"() {
      init_Symbol();
      init_getRawTag();
      init_objectToString();
      nullTag = "[object Null]";
      undefinedTag = "[object Undefined]";
      symToStringTag2 = Symbol_default ? Symbol_default.toStringTag : void 0;
      baseGetTag_default = baseGetTag;
    }
  });

  // node_modules/lodash-es/isObjectLike.js
  function isObjectLike(value) {
    return value != null && typeof value == "object";
  }
  var isObjectLike_default;
  var init_isObjectLike = __esm({
    "node_modules/lodash-es/isObjectLike.js"() {
      isObjectLike_default = isObjectLike;
    }
  });

  // node_modules/lodash-es/isArray.js
  var isArray3, isArray_default;
  var init_isArray = __esm({
    "node_modules/lodash-es/isArray.js"() {
      isArray3 = Array.isArray;
      isArray_default = isArray3;
    }
  });

  // node_modules/lodash-es/isObject.js
  function isObject3(value) {
    var type = typeof value;
    return value != null && (type == "object" || type == "function");
  }
  var isObject_default;
  var init_isObject = __esm({
    "node_modules/lodash-es/isObject.js"() {
      isObject_default = isObject3;
    }
  });

  // node_modules/lodash-es/identity.js
  function identity(value) {
    return value;
  }
  var identity_default;
  var init_identity = __esm({
    "node_modules/lodash-es/identity.js"() {
      identity_default = identity;
    }
  });

  // node_modules/lodash-es/isFunction.js
  function isFunction3(value) {
    if (!isObject_default(value)) {
      return false;
    }
    var tag = baseGetTag_default(value);
    return tag == funcTag || tag == genTag || tag == asyncTag || tag == proxyTag;
  }
  var asyncTag, funcTag, genTag, proxyTag, isFunction_default;
  var init_isFunction = __esm({
    "node_modules/lodash-es/isFunction.js"() {
      init_baseGetTag();
      init_isObject();
      asyncTag = "[object AsyncFunction]";
      funcTag = "[object Function]";
      genTag = "[object GeneratorFunction]";
      proxyTag = "[object Proxy]";
      isFunction_default = isFunction3;
    }
  });

  // node_modules/lodash-es/_coreJsData.js
  var coreJsData, coreJsData_default;
  var init_coreJsData = __esm({
    "node_modules/lodash-es/_coreJsData.js"() {
      init_root();
      coreJsData = root_default["__core-js_shared__"];
      coreJsData_default = coreJsData;
    }
  });

  // node_modules/lodash-es/_isMasked.js
  function isMasked(func) {
    return !!maskSrcKey && maskSrcKey in func;
  }
  var maskSrcKey, isMasked_default;
  var init_isMasked = __esm({
    "node_modules/lodash-es/_isMasked.js"() {
      init_coreJsData();
      maskSrcKey = function() {
        var uid2 = /[^.]+$/.exec(coreJsData_default && coreJsData_default.keys && coreJsData_default.keys.IE_PROTO || "");
        return uid2 ? "Symbol(src)_1." + uid2 : "";
      }();
      isMasked_default = isMasked;
    }
  });

  // node_modules/lodash-es/_toSource.js
  function toSource(func) {
    if (func != null) {
      try {
        return funcToString.call(func);
      } catch (e) {
      }
      try {
        return func + "";
      } catch (e) {
      }
    }
    return "";
  }
  var funcProto, funcToString, toSource_default;
  var init_toSource = __esm({
    "node_modules/lodash-es/_toSource.js"() {
      funcProto = Function.prototype;
      funcToString = funcProto.toString;
      toSource_default = toSource;
    }
  });

  // node_modules/lodash-es/_baseIsNative.js
  function baseIsNative(value) {
    if (!isObject_default(value) || isMasked_default(value)) {
      return false;
    }
    var pattern = isFunction_default(value) ? reIsNative : reIsHostCtor;
    return pattern.test(toSource_default(value));
  }
  var reRegExpChar, reIsHostCtor, funcProto2, objectProto3, funcToString2, hasOwnProperty4, reIsNative, baseIsNative_default;
  var init_baseIsNative = __esm({
    "node_modules/lodash-es/_baseIsNative.js"() {
      init_isFunction();
      init_isMasked();
      init_isObject();
      init_toSource();
      reRegExpChar = /[\\^$.*+?()[\]{}|]/g;
      reIsHostCtor = /^\[object .+?Constructor\]$/;
      funcProto2 = Function.prototype;
      objectProto3 = Object.prototype;
      funcToString2 = funcProto2.toString;
      hasOwnProperty4 = objectProto3.hasOwnProperty;
      reIsNative = RegExp(
        "^" + funcToString2.call(hasOwnProperty4).replace(reRegExpChar, "\\$&").replace(/hasOwnProperty|(function).*?(?=\\\()| for .+?(?=\\\])/g, "$1.*?") + "$"
      );
      baseIsNative_default = baseIsNative;
    }
  });

  // node_modules/lodash-es/_getValue.js
  function getValue(object, key) {
    return object == null ? void 0 : object[key];
  }
  var getValue_default;
  var init_getValue = __esm({
    "node_modules/lodash-es/_getValue.js"() {
      getValue_default = getValue;
    }
  });

  // node_modules/lodash-es/_getNative.js
  function getNative(object, key) {
    var value = getValue_default(object, key);
    return baseIsNative_default(value) ? value : void 0;
  }
  var getNative_default;
  var init_getNative = __esm({
    "node_modules/lodash-es/_getNative.js"() {
      init_baseIsNative();
      init_getValue();
      getNative_default = getNative;
    }
  });

  // node_modules/lodash-es/_WeakMap.js
  var WeakMap2, WeakMap_default;
  var init_WeakMap = __esm({
    "node_modules/lodash-es/_WeakMap.js"() {
      init_getNative();
      init_root();
      WeakMap2 = getNative_default(root_default, "WeakMap");
      WeakMap_default = WeakMap2;
    }
  });

  // node_modules/lodash-es/_baseCreate.js
  var objectCreate, baseCreate, baseCreate_default;
  var init_baseCreate = __esm({
    "node_modules/lodash-es/_baseCreate.js"() {
      init_isObject();
      objectCreate = Object.create;
      baseCreate = /* @__PURE__ */ function() {
        function object() {
        }
        return function(proto) {
          if (!isObject_default(proto)) {
            return {};
          }
          if (objectCreate) {
            return objectCreate(proto);
          }
          object.prototype = proto;
          var result = new object();
          object.prototype = void 0;
          return result;
        };
      }();
      baseCreate_default = baseCreate;
    }
  });

  // node_modules/lodash-es/_apply.js
  function apply(func, thisArg, args) {
    switch (args.length) {
      case 0:
        return func.call(thisArg);
      case 1:
        return func.call(thisArg, args[0]);
      case 2:
        return func.call(thisArg, args[0], args[1]);
      case 3:
        return func.call(thisArg, args[0], args[1], args[2]);
    }
    return func.apply(thisArg, args);
  }
  var apply_default;
  var init_apply = __esm({
    "node_modules/lodash-es/_apply.js"() {
      apply_default = apply;
    }
  });

  // node_modules/lodash-es/_copyArray.js
  function copyArray(source, array) {
    var index = -1, length = source.length;
    array || (array = Array(length));
    while (++index < length) {
      array[index] = source[index];
    }
    return array;
  }
  var copyArray_default;
  var init_copyArray = __esm({
    "node_modules/lodash-es/_copyArray.js"() {
      copyArray_default = copyArray;
    }
  });

  // node_modules/lodash-es/_shortOut.js
  function shortOut(func) {
    var count = 0, lastCalled = 0;
    return function() {
      var stamp = nativeNow(), remaining = HOT_SPAN - (stamp - lastCalled);
      lastCalled = stamp;
      if (remaining > 0) {
        if (++count >= HOT_COUNT) {
          return arguments[0];
        }
      } else {
        count = 0;
      }
      return func.apply(void 0, arguments);
    };
  }
  var HOT_COUNT, HOT_SPAN, nativeNow, shortOut_default;
  var init_shortOut = __esm({
    "node_modules/lodash-es/_shortOut.js"() {
      HOT_COUNT = 800;
      HOT_SPAN = 16;
      nativeNow = Date.now;
      shortOut_default = shortOut;
    }
  });

  // node_modules/lodash-es/constant.js
  function constant(value) {
    return function() {
      return value;
    };
  }
  var constant_default;
  var init_constant = __esm({
    "node_modules/lodash-es/constant.js"() {
      constant_default = constant;
    }
  });

  // node_modules/lodash-es/_defineProperty.js
  var defineProperty, defineProperty_default;
  var init_defineProperty = __esm({
    "node_modules/lodash-es/_defineProperty.js"() {
      init_getNative();
      defineProperty = function() {
        try {
          var func = getNative_default(Object, "defineProperty");
          func({}, "", {});
          return func;
        } catch (e) {
        }
      }();
      defineProperty_default = defineProperty;
    }
  });

  // node_modules/lodash-es/_baseSetToString.js
  var baseSetToString, baseSetToString_default;
  var init_baseSetToString = __esm({
    "node_modules/lodash-es/_baseSetToString.js"() {
      init_constant();
      init_defineProperty();
      init_identity();
      baseSetToString = !defineProperty_default ? identity_default : function(func, string) {
        return defineProperty_default(func, "toString", {
          "configurable": true,
          "enumerable": false,
          "value": constant_default(string),
          "writable": true
        });
      };
      baseSetToString_default = baseSetToString;
    }
  });

  // node_modules/lodash-es/_setToString.js
  var setToString, setToString_default;
  var init_setToString = __esm({
    "node_modules/lodash-es/_setToString.js"() {
      init_baseSetToString();
      init_shortOut();
      setToString = shortOut_default(baseSetToString_default);
      setToString_default = setToString;
    }
  });

  // node_modules/lodash-es/_arrayEach.js
  function arrayEach(array, iteratee) {
    var index = -1, length = array == null ? 0 : array.length;
    while (++index < length) {
      if (iteratee(array[index], index, array) === false) {
        break;
      }
    }
    return array;
  }
  var arrayEach_default;
  var init_arrayEach = __esm({
    "node_modules/lodash-es/_arrayEach.js"() {
      arrayEach_default = arrayEach;
    }
  });

  // node_modules/lodash-es/_isIndex.js
  function isIndex(value, length) {
    var type = typeof value;
    length = length == null ? MAX_SAFE_INTEGER : length;
    return !!length && (type == "number" || type != "symbol" && reIsUint.test(value)) && (value > -1 && value % 1 == 0 && value < length);
  }
  var MAX_SAFE_INTEGER, reIsUint, isIndex_default;
  var init_isIndex = __esm({
    "node_modules/lodash-es/_isIndex.js"() {
      MAX_SAFE_INTEGER = 9007199254740991;
      reIsUint = /^(?:0|[1-9]\d*)$/;
      isIndex_default = isIndex;
    }
  });

  // node_modules/lodash-es/_baseAssignValue.js
  function baseAssignValue(object, key, value) {
    if (key == "__proto__" && defineProperty_default) {
      defineProperty_default(object, key, {
        "configurable": true,
        "enumerable": true,
        "value": value,
        "writable": true
      });
    } else {
      object[key] = value;
    }
  }
  var baseAssignValue_default;
  var init_baseAssignValue = __esm({
    "node_modules/lodash-es/_baseAssignValue.js"() {
      init_defineProperty();
      baseAssignValue_default = baseAssignValue;
    }
  });

  // node_modules/lodash-es/eq.js
  function eq(value, other) {
    return value === other || value !== value && other !== other;
  }
  var eq_default;
  var init_eq = __esm({
    "node_modules/lodash-es/eq.js"() {
      eq_default = eq;
    }
  });

  // node_modules/lodash-es/_assignValue.js
  function assignValue(object, key, value) {
    var objValue = object[key];
    if (!(hasOwnProperty5.call(object, key) && eq_default(objValue, value)) || value === void 0 && !(key in object)) {
      baseAssignValue_default(object, key, value);
    }
  }
  var objectProto4, hasOwnProperty5, assignValue_default;
  var init_assignValue = __esm({
    "node_modules/lodash-es/_assignValue.js"() {
      init_baseAssignValue();
      init_eq();
      objectProto4 = Object.prototype;
      hasOwnProperty5 = objectProto4.hasOwnProperty;
      assignValue_default = assignValue;
    }
  });

  // node_modules/lodash-es/_copyObject.js
  function copyObject(source, props, object, customizer) {
    var isNew = !object;
    object || (object = {});
    var index = -1, length = props.length;
    while (++index < length) {
      var key = props[index];
      var newValue = customizer ? customizer(object[key], source[key], key, object, source) : void 0;
      if (newValue === void 0) {
        newValue = source[key];
      }
      if (isNew) {
        baseAssignValue_default(object, key, newValue);
      } else {
        assignValue_default(object, key, newValue);
      }
    }
    return object;
  }
  var copyObject_default;
  var init_copyObject = __esm({
    "node_modules/lodash-es/_copyObject.js"() {
      init_assignValue();
      init_baseAssignValue();
      copyObject_default = copyObject;
    }
  });

  // node_modules/lodash-es/_overRest.js
  function overRest(func, start2, transform) {
    start2 = nativeMax(start2 === void 0 ? func.length - 1 : start2, 0);
    return function() {
      var args = arguments, index = -1, length = nativeMax(args.length - start2, 0), array = Array(length);
      while (++index < length) {
        array[index] = args[start2 + index];
      }
      index = -1;
      var otherArgs = Array(start2 + 1);
      while (++index < start2) {
        otherArgs[index] = args[index];
      }
      otherArgs[start2] = transform(array);
      return apply_default(func, this, otherArgs);
    };
  }
  var nativeMax, overRest_default;
  var init_overRest = __esm({
    "node_modules/lodash-es/_overRest.js"() {
      init_apply();
      nativeMax = Math.max;
      overRest_default = overRest;
    }
  });

  // node_modules/lodash-es/_baseRest.js
  function baseRest(func, start2) {
    return setToString_default(overRest_default(func, start2, identity_default), func + "");
  }
  var baseRest_default;
  var init_baseRest = __esm({
    "node_modules/lodash-es/_baseRest.js"() {
      init_identity();
      init_overRest();
      init_setToString();
      baseRest_default = baseRest;
    }
  });

  // node_modules/lodash-es/isLength.js
  function isLength(value) {
    return typeof value == "number" && value > -1 && value % 1 == 0 && value <= MAX_SAFE_INTEGER2;
  }
  var MAX_SAFE_INTEGER2, isLength_default;
  var init_isLength = __esm({
    "node_modules/lodash-es/isLength.js"() {
      MAX_SAFE_INTEGER2 = 9007199254740991;
      isLength_default = isLength;
    }
  });

  // node_modules/lodash-es/isArrayLike.js
  function isArrayLike(value) {
    return value != null && isLength_default(value.length) && !isFunction_default(value);
  }
  var isArrayLike_default;
  var init_isArrayLike = __esm({
    "node_modules/lodash-es/isArrayLike.js"() {
      init_isFunction();
      init_isLength();
      isArrayLike_default = isArrayLike;
    }
  });

  // node_modules/lodash-es/_isIterateeCall.js
  function isIterateeCall(value, index, object) {
    if (!isObject_default(object)) {
      return false;
    }
    var type = typeof index;
    if (type == "number" ? isArrayLike_default(object) && isIndex_default(index, object.length) : type == "string" && index in object) {
      return eq_default(object[index], value);
    }
    return false;
  }
  var isIterateeCall_default;
  var init_isIterateeCall = __esm({
    "node_modules/lodash-es/_isIterateeCall.js"() {
      init_eq();
      init_isArrayLike();
      init_isIndex();
      init_isObject();
      isIterateeCall_default = isIterateeCall;
    }
  });

  // node_modules/lodash-es/_createAssigner.js
  function createAssigner(assigner) {
    return baseRest_default(function(object, sources) {
      var index = -1, length = sources.length, customizer = length > 1 ? sources[length - 1] : void 0, guard = length > 2 ? sources[2] : void 0;
      customizer = assigner.length > 3 && typeof customizer == "function" ? (length--, customizer) : void 0;
      if (guard && isIterateeCall_default(sources[0], sources[1], guard)) {
        customizer = length < 3 ? void 0 : customizer;
        length = 1;
      }
      object = Object(object);
      while (++index < length) {
        var source = sources[index];
        if (source) {
          assigner(object, source, index, customizer);
        }
      }
      return object;
    });
  }
  var createAssigner_default;
  var init_createAssigner = __esm({
    "node_modules/lodash-es/_createAssigner.js"() {
      init_baseRest();
      init_isIterateeCall();
      createAssigner_default = createAssigner;
    }
  });

  // node_modules/lodash-es/_isPrototype.js
  function isPrototype(value) {
    var Ctor = value && value.constructor, proto = typeof Ctor == "function" && Ctor.prototype || objectProto5;
    return value === proto;
  }
  var objectProto5, isPrototype_default;
  var init_isPrototype = __esm({
    "node_modules/lodash-es/_isPrototype.js"() {
      objectProto5 = Object.prototype;
      isPrototype_default = isPrototype;
    }
  });

  // node_modules/lodash-es/_baseTimes.js
  function baseTimes(n, iteratee) {
    var index = -1, result = Array(n);
    while (++index < n) {
      result[index] = iteratee(index);
    }
    return result;
  }
  var baseTimes_default;
  var init_baseTimes = __esm({
    "node_modules/lodash-es/_baseTimes.js"() {
      baseTimes_default = baseTimes;
    }
  });

  // node_modules/lodash-es/_baseIsArguments.js
  function baseIsArguments(value) {
    return isObjectLike_default(value) && baseGetTag_default(value) == argsTag;
  }
  var argsTag, baseIsArguments_default;
  var init_baseIsArguments = __esm({
    "node_modules/lodash-es/_baseIsArguments.js"() {
      init_baseGetTag();
      init_isObjectLike();
      argsTag = "[object Arguments]";
      baseIsArguments_default = baseIsArguments;
    }
  });

  // node_modules/lodash-es/isArguments.js
  var objectProto6, hasOwnProperty6, propertyIsEnumerable, isArguments, isArguments_default;
  var init_isArguments = __esm({
    "node_modules/lodash-es/isArguments.js"() {
      init_baseIsArguments();
      init_isObjectLike();
      objectProto6 = Object.prototype;
      hasOwnProperty6 = objectProto6.hasOwnProperty;
      propertyIsEnumerable = objectProto6.propertyIsEnumerable;
      isArguments = baseIsArguments_default(/* @__PURE__ */ function() {
        return arguments;
      }()) ? baseIsArguments_default : function(value) {
        return isObjectLike_default(value) && hasOwnProperty6.call(value, "callee") && !propertyIsEnumerable.call(value, "callee");
      };
      isArguments_default = isArguments;
    }
  });

  // node_modules/lodash-es/stubFalse.js
  function stubFalse() {
    return false;
  }
  var stubFalse_default;
  var init_stubFalse = __esm({
    "node_modules/lodash-es/stubFalse.js"() {
      stubFalse_default = stubFalse;
    }
  });

  // node_modules/lodash-es/isBuffer.js
  var freeExports, freeModule, moduleExports, Buffer2, nativeIsBuffer, isBuffer2, isBuffer_default;
  var init_isBuffer = __esm({
    "node_modules/lodash-es/isBuffer.js"() {
      init_root();
      init_stubFalse();
      freeExports = typeof exports == "object" && exports && !exports.nodeType && exports;
      freeModule = freeExports && typeof module == "object" && module && !module.nodeType && module;
      moduleExports = freeModule && freeModule.exports === freeExports;
      Buffer2 = moduleExports ? root_default.Buffer : void 0;
      nativeIsBuffer = Buffer2 ? Buffer2.isBuffer : void 0;
      isBuffer2 = nativeIsBuffer || stubFalse_default;
      isBuffer_default = isBuffer2;
    }
  });

  // node_modules/lodash-es/_baseIsTypedArray.js
  function baseIsTypedArray(value) {
    return isObjectLike_default(value) && isLength_default(value.length) && !!typedArrayTags[baseGetTag_default(value)];
  }
  var argsTag2, arrayTag, boolTag, dateTag, errorTag, funcTag2, mapTag, numberTag, objectTag, regexpTag, setTag, stringTag, weakMapTag, arrayBufferTag, dataViewTag, float32Tag, float64Tag, int8Tag, int16Tag, int32Tag, uint8Tag, uint8ClampedTag, uint16Tag, uint32Tag, typedArrayTags, baseIsTypedArray_default;
  var init_baseIsTypedArray = __esm({
    "node_modules/lodash-es/_baseIsTypedArray.js"() {
      init_baseGetTag();
      init_isLength();
      init_isObjectLike();
      argsTag2 = "[object Arguments]";
      arrayTag = "[object Array]";
      boolTag = "[object Boolean]";
      dateTag = "[object Date]";
      errorTag = "[object Error]";
      funcTag2 = "[object Function]";
      mapTag = "[object Map]";
      numberTag = "[object Number]";
      objectTag = "[object Object]";
      regexpTag = "[object RegExp]";
      setTag = "[object Set]";
      stringTag = "[object String]";
      weakMapTag = "[object WeakMap]";
      arrayBufferTag = "[object ArrayBuffer]";
      dataViewTag = "[object DataView]";
      float32Tag = "[object Float32Array]";
      float64Tag = "[object Float64Array]";
      int8Tag = "[object Int8Array]";
      int16Tag = "[object Int16Array]";
      int32Tag = "[object Int32Array]";
      uint8Tag = "[object Uint8Array]";
      uint8ClampedTag = "[object Uint8ClampedArray]";
      uint16Tag = "[object Uint16Array]";
      uint32Tag = "[object Uint32Array]";
      typedArrayTags = {};
      typedArrayTags[float32Tag] = typedArrayTags[float64Tag] = typedArrayTags[int8Tag] = typedArrayTags[int16Tag] = typedArrayTags[int32Tag] = typedArrayTags[uint8Tag] = typedArrayTags[uint8ClampedTag] = typedArrayTags[uint16Tag] = typedArrayTags[uint32Tag] = true;
      typedArrayTags[argsTag2] = typedArrayTags[arrayTag] = typedArrayTags[arrayBufferTag] = typedArrayTags[boolTag] = typedArrayTags[dataViewTag] = typedArrayTags[dateTag] = typedArrayTags[errorTag] = typedArrayTags[funcTag2] = typedArrayTags[mapTag] = typedArrayTags[numberTag] = typedArrayTags[objectTag] = typedArrayTags[regexpTag] = typedArrayTags[setTag] = typedArrayTags[stringTag] = typedArrayTags[weakMapTag] = false;
      baseIsTypedArray_default = baseIsTypedArray;
    }
  });

  // node_modules/lodash-es/_baseUnary.js
  function baseUnary(func) {
    return function(value) {
      return func(value);
    };
  }
  var baseUnary_default;
  var init_baseUnary = __esm({
    "node_modules/lodash-es/_baseUnary.js"() {
      baseUnary_default = baseUnary;
    }
  });

  // node_modules/lodash-es/_nodeUtil.js
  var freeExports2, freeModule2, moduleExports2, freeProcess, nodeUtil, nodeUtil_default;
  var init_nodeUtil = __esm({
    "node_modules/lodash-es/_nodeUtil.js"() {
      init_freeGlobal();
      freeExports2 = typeof exports == "object" && exports && !exports.nodeType && exports;
      freeModule2 = freeExports2 && typeof module == "object" && module && !module.nodeType && module;
      moduleExports2 = freeModule2 && freeModule2.exports === freeExports2;
      freeProcess = moduleExports2 && freeGlobal_default.process;
      nodeUtil = function() {
        try {
          var types = freeModule2 && freeModule2.require && freeModule2.require("util").types;
          if (types) {
            return types;
          }
          return freeProcess && freeProcess.binding && freeProcess.binding("util");
        } catch (e) {
        }
      }();
      nodeUtil_default = nodeUtil;
    }
  });

  // node_modules/lodash-es/isTypedArray.js
  var nodeIsTypedArray, isTypedArray2, isTypedArray_default;
  var init_isTypedArray = __esm({
    "node_modules/lodash-es/isTypedArray.js"() {
      init_baseIsTypedArray();
      init_baseUnary();
      init_nodeUtil();
      nodeIsTypedArray = nodeUtil_default && nodeUtil_default.isTypedArray;
      isTypedArray2 = nodeIsTypedArray ? baseUnary_default(nodeIsTypedArray) : baseIsTypedArray_default;
      isTypedArray_default = isTypedArray2;
    }
  });

  // node_modules/lodash-es/_arrayLikeKeys.js
  function arrayLikeKeys(value, inherited) {
    var isArr = isArray_default(value), isArg = !isArr && isArguments_default(value), isBuff = !isArr && !isArg && isBuffer_default(value), isType = !isArr && !isArg && !isBuff && isTypedArray_default(value), skipIndexes = isArr || isArg || isBuff || isType, result = skipIndexes ? baseTimes_default(value.length, String) : [], length = result.length;
    for (var key in value) {
      if ((inherited || hasOwnProperty7.call(value, key)) && !(skipIndexes && // Safari 9 has enumerable `arguments.length` in strict mode.
      (key == "length" || // Node.js 0.10 has enumerable non-index properties on buffers.
      isBuff && (key == "offset" || key == "parent") || // PhantomJS 2 has enumerable non-index properties on typed arrays.
      isType && (key == "buffer" || key == "byteLength" || key == "byteOffset") || // Skip index properties.
      isIndex_default(key, length)))) {
        result.push(key);
      }
    }
    return result;
  }
  var objectProto7, hasOwnProperty7, arrayLikeKeys_default;
  var init_arrayLikeKeys = __esm({
    "node_modules/lodash-es/_arrayLikeKeys.js"() {
      init_baseTimes();
      init_isArguments();
      init_isArray();
      init_isBuffer();
      init_isIndex();
      init_isTypedArray();
      objectProto7 = Object.prototype;
      hasOwnProperty7 = objectProto7.hasOwnProperty;
      arrayLikeKeys_default = arrayLikeKeys;
    }
  });

  // node_modules/lodash-es/_overArg.js
  function overArg(func, transform) {
    return function(arg) {
      return func(transform(arg));
    };
  }
  var overArg_default;
  var init_overArg = __esm({
    "node_modules/lodash-es/_overArg.js"() {
      overArg_default = overArg;
    }
  });

  // node_modules/lodash-es/_nativeKeys.js
  var nativeKeys, nativeKeys_default;
  var init_nativeKeys = __esm({
    "node_modules/lodash-es/_nativeKeys.js"() {
      init_overArg();
      nativeKeys = overArg_default(Object.keys, Object);
      nativeKeys_default = nativeKeys;
    }
  });

  // node_modules/lodash-es/_baseKeys.js
  function baseKeys(object) {
    if (!isPrototype_default(object)) {
      return nativeKeys_default(object);
    }
    var result = [];
    for (var key in Object(object)) {
      if (hasOwnProperty8.call(object, key) && key != "constructor") {
        result.push(key);
      }
    }
    return result;
  }
  var objectProto8, hasOwnProperty8, baseKeys_default;
  var init_baseKeys = __esm({
    "node_modules/lodash-es/_baseKeys.js"() {
      init_isPrototype();
      init_nativeKeys();
      objectProto8 = Object.prototype;
      hasOwnProperty8 = objectProto8.hasOwnProperty;
      baseKeys_default = baseKeys;
    }
  });

  // node_modules/lodash-es/keys.js
  function keys(object) {
    return isArrayLike_default(object) ? arrayLikeKeys_default(object) : baseKeys_default(object);
  }
  var keys_default;
  var init_keys = __esm({
    "node_modules/lodash-es/keys.js"() {
      init_arrayLikeKeys();
      init_baseKeys();
      init_isArrayLike();
      keys_default = keys;
    }
  });

  // node_modules/lodash-es/_nativeKeysIn.js
  function nativeKeysIn(object) {
    var result = [];
    if (object != null) {
      for (var key in Object(object)) {
        result.push(key);
      }
    }
    return result;
  }
  var nativeKeysIn_default;
  var init_nativeKeysIn = __esm({
    "node_modules/lodash-es/_nativeKeysIn.js"() {
      nativeKeysIn_default = nativeKeysIn;
    }
  });

  // node_modules/lodash-es/_baseKeysIn.js
  function baseKeysIn(object) {
    if (!isObject_default(object)) {
      return nativeKeysIn_default(object);
    }
    var isProto = isPrototype_default(object), result = [];
    for (var key in object) {
      if (!(key == "constructor" && (isProto || !hasOwnProperty9.call(object, key)))) {
        result.push(key);
      }
    }
    return result;
  }
  var objectProto9, hasOwnProperty9, baseKeysIn_default;
  var init_baseKeysIn = __esm({
    "node_modules/lodash-es/_baseKeysIn.js"() {
      init_isObject();
      init_isPrototype();
      init_nativeKeysIn();
      objectProto9 = Object.prototype;
      hasOwnProperty9 = objectProto9.hasOwnProperty;
      baseKeysIn_default = baseKeysIn;
    }
  });

  // node_modules/lodash-es/keysIn.js
  function keysIn(object) {
    return isArrayLike_default(object) ? arrayLikeKeys_default(object, true) : baseKeysIn_default(object);
  }
  var keysIn_default;
  var init_keysIn = __esm({
    "node_modules/lodash-es/keysIn.js"() {
      init_arrayLikeKeys();
      init_baseKeysIn();
      init_isArrayLike();
      keysIn_default = keysIn;
    }
  });

  // node_modules/lodash-es/_nativeCreate.js
  var nativeCreate, nativeCreate_default;
  var init_nativeCreate = __esm({
    "node_modules/lodash-es/_nativeCreate.js"() {
      init_getNative();
      nativeCreate = getNative_default(Object, "create");
      nativeCreate_default = nativeCreate;
    }
  });

  // node_modules/lodash-es/_hashClear.js
  function hashClear() {
    this.__data__ = nativeCreate_default ? nativeCreate_default(null) : {};
    this.size = 0;
  }
  var hashClear_default;
  var init_hashClear = __esm({
    "node_modules/lodash-es/_hashClear.js"() {
      init_nativeCreate();
      hashClear_default = hashClear;
    }
  });

  // node_modules/lodash-es/_hashDelete.js
  function hashDelete(key) {
    var result = this.has(key) && delete this.__data__[key];
    this.size -= result ? 1 : 0;
    return result;
  }
  var hashDelete_default;
  var init_hashDelete = __esm({
    "node_modules/lodash-es/_hashDelete.js"() {
      hashDelete_default = hashDelete;
    }
  });

  // node_modules/lodash-es/_hashGet.js
  function hashGet(key) {
    var data2 = this.__data__;
    if (nativeCreate_default) {
      var result = data2[key];
      return result === HASH_UNDEFINED ? void 0 : result;
    }
    return hasOwnProperty10.call(data2, key) ? data2[key] : void 0;
  }
  var HASH_UNDEFINED, objectProto10, hasOwnProperty10, hashGet_default;
  var init_hashGet = __esm({
    "node_modules/lodash-es/_hashGet.js"() {
      init_nativeCreate();
      HASH_UNDEFINED = "__lodash_hash_undefined__";
      objectProto10 = Object.prototype;
      hasOwnProperty10 = objectProto10.hasOwnProperty;
      hashGet_default = hashGet;
    }
  });

  // node_modules/lodash-es/_hashHas.js
  function hashHas(key) {
    var data2 = this.__data__;
    return nativeCreate_default ? data2[key] !== void 0 : hasOwnProperty11.call(data2, key);
  }
  var objectProto11, hasOwnProperty11, hashHas_default;
  var init_hashHas = __esm({
    "node_modules/lodash-es/_hashHas.js"() {
      init_nativeCreate();
      objectProto11 = Object.prototype;
      hasOwnProperty11 = objectProto11.hasOwnProperty;
      hashHas_default = hashHas;
    }
  });

  // node_modules/lodash-es/_hashSet.js
  function hashSet(key, value) {
    var data2 = this.__data__;
    this.size += this.has(key) ? 0 : 1;
    data2[key] = nativeCreate_default && value === void 0 ? HASH_UNDEFINED2 : value;
    return this;
  }
  var HASH_UNDEFINED2, hashSet_default;
  var init_hashSet = __esm({
    "node_modules/lodash-es/_hashSet.js"() {
      init_nativeCreate();
      HASH_UNDEFINED2 = "__lodash_hash_undefined__";
      hashSet_default = hashSet;
    }
  });

  // node_modules/lodash-es/_Hash.js
  function Hash(entries) {
    var index = -1, length = entries == null ? 0 : entries.length;
    this.clear();
    while (++index < length) {
      var entry = entries[index];
      this.set(entry[0], entry[1]);
    }
  }
  var Hash_default;
  var init_Hash = __esm({
    "node_modules/lodash-es/_Hash.js"() {
      init_hashClear();
      init_hashDelete();
      init_hashGet();
      init_hashHas();
      init_hashSet();
      Hash.prototype.clear = hashClear_default;
      Hash.prototype["delete"] = hashDelete_default;
      Hash.prototype.get = hashGet_default;
      Hash.prototype.has = hashHas_default;
      Hash.prototype.set = hashSet_default;
      Hash_default = Hash;
    }
  });

  // node_modules/lodash-es/_listCacheClear.js
  function listCacheClear() {
    this.__data__ = [];
    this.size = 0;
  }
  var listCacheClear_default;
  var init_listCacheClear = __esm({
    "node_modules/lodash-es/_listCacheClear.js"() {
      listCacheClear_default = listCacheClear;
    }
  });

  // node_modules/lodash-es/_assocIndexOf.js
  function assocIndexOf(array, key) {
    var length = array.length;
    while (length--) {
      if (eq_default(array[length][0], key)) {
        return length;
      }
    }
    return -1;
  }
  var assocIndexOf_default;
  var init_assocIndexOf = __esm({
    "node_modules/lodash-es/_assocIndexOf.js"() {
      init_eq();
      assocIndexOf_default = assocIndexOf;
    }
  });

  // node_modules/lodash-es/_listCacheDelete.js
  function listCacheDelete(key) {
    var data2 = this.__data__, index = assocIndexOf_default(data2, key);
    if (index < 0) {
      return false;
    }
    var lastIndex = data2.length - 1;
    if (index == lastIndex) {
      data2.pop();
    } else {
      splice.call(data2, index, 1);
    }
    --this.size;
    return true;
  }
  var arrayProto, splice, listCacheDelete_default;
  var init_listCacheDelete = __esm({
    "node_modules/lodash-es/_listCacheDelete.js"() {
      init_assocIndexOf();
      arrayProto = Array.prototype;
      splice = arrayProto.splice;
      listCacheDelete_default = listCacheDelete;
    }
  });

  // node_modules/lodash-es/_listCacheGet.js
  function listCacheGet(key) {
    var data2 = this.__data__, index = assocIndexOf_default(data2, key);
    return index < 0 ? void 0 : data2[index][1];
  }
  var listCacheGet_default;
  var init_listCacheGet = __esm({
    "node_modules/lodash-es/_listCacheGet.js"() {
      init_assocIndexOf();
      listCacheGet_default = listCacheGet;
    }
  });

  // node_modules/lodash-es/_listCacheHas.js
  function listCacheHas(key) {
    return assocIndexOf_default(this.__data__, key) > -1;
  }
  var listCacheHas_default;
  var init_listCacheHas = __esm({
    "node_modules/lodash-es/_listCacheHas.js"() {
      init_assocIndexOf();
      listCacheHas_default = listCacheHas;
    }
  });

  // node_modules/lodash-es/_listCacheSet.js
  function listCacheSet(key, value) {
    var data2 = this.__data__, index = assocIndexOf_default(data2, key);
    if (index < 0) {
      ++this.size;
      data2.push([key, value]);
    } else {
      data2[index][1] = value;
    }
    return this;
  }
  var listCacheSet_default;
  var init_listCacheSet = __esm({
    "node_modules/lodash-es/_listCacheSet.js"() {
      init_assocIndexOf();
      listCacheSet_default = listCacheSet;
    }
  });

  // node_modules/lodash-es/_ListCache.js
  function ListCache(entries) {
    var index = -1, length = entries == null ? 0 : entries.length;
    this.clear();
    while (++index < length) {
      var entry = entries[index];
      this.set(entry[0], entry[1]);
    }
  }
  var ListCache_default;
  var init_ListCache = __esm({
    "node_modules/lodash-es/_ListCache.js"() {
      init_listCacheClear();
      init_listCacheDelete();
      init_listCacheGet();
      init_listCacheHas();
      init_listCacheSet();
      ListCache.prototype.clear = listCacheClear_default;
      ListCache.prototype["delete"] = listCacheDelete_default;
      ListCache.prototype.get = listCacheGet_default;
      ListCache.prototype.has = listCacheHas_default;
      ListCache.prototype.set = listCacheSet_default;
      ListCache_default = ListCache;
    }
  });

  // node_modules/lodash-es/_Map.js
  var Map2, Map_default;
  var init_Map = __esm({
    "node_modules/lodash-es/_Map.js"() {
      init_getNative();
      init_root();
      Map2 = getNative_default(root_default, "Map");
      Map_default = Map2;
    }
  });

  // node_modules/lodash-es/_mapCacheClear.js
  function mapCacheClear() {
    this.size = 0;
    this.__data__ = {
      "hash": new Hash_default(),
      "map": new (Map_default || ListCache_default)(),
      "string": new Hash_default()
    };
  }
  var mapCacheClear_default;
  var init_mapCacheClear = __esm({
    "node_modules/lodash-es/_mapCacheClear.js"() {
      init_Hash();
      init_ListCache();
      init_Map();
      mapCacheClear_default = mapCacheClear;
    }
  });

  // node_modules/lodash-es/_isKeyable.js
  function isKeyable(value) {
    var type = typeof value;
    return type == "string" || type == "number" || type == "symbol" || type == "boolean" ? value !== "__proto__" : value === null;
  }
  var isKeyable_default;
  var init_isKeyable = __esm({
    "node_modules/lodash-es/_isKeyable.js"() {
      isKeyable_default = isKeyable;
    }
  });

  // node_modules/lodash-es/_getMapData.js
  function getMapData(map, key) {
    var data2 = map.__data__;
    return isKeyable_default(key) ? data2[typeof key == "string" ? "string" : "hash"] : data2.map;
  }
  var getMapData_default;
  var init_getMapData = __esm({
    "node_modules/lodash-es/_getMapData.js"() {
      init_isKeyable();
      getMapData_default = getMapData;
    }
  });

  // node_modules/lodash-es/_mapCacheDelete.js
  function mapCacheDelete(key) {
    var result = getMapData_default(this, key)["delete"](key);
    this.size -= result ? 1 : 0;
    return result;
  }
  var mapCacheDelete_default;
  var init_mapCacheDelete = __esm({
    "node_modules/lodash-es/_mapCacheDelete.js"() {
      init_getMapData();
      mapCacheDelete_default = mapCacheDelete;
    }
  });

  // node_modules/lodash-es/_mapCacheGet.js
  function mapCacheGet(key) {
    return getMapData_default(this, key).get(key);
  }
  var mapCacheGet_default;
  var init_mapCacheGet = __esm({
    "node_modules/lodash-es/_mapCacheGet.js"() {
      init_getMapData();
      mapCacheGet_default = mapCacheGet;
    }
  });

  // node_modules/lodash-es/_mapCacheHas.js
  function mapCacheHas(key) {
    return getMapData_default(this, key).has(key);
  }
  var mapCacheHas_default;
  var init_mapCacheHas = __esm({
    "node_modules/lodash-es/_mapCacheHas.js"() {
      init_getMapData();
      mapCacheHas_default = mapCacheHas;
    }
  });

  // node_modules/lodash-es/_mapCacheSet.js
  function mapCacheSet(key, value) {
    var data2 = getMapData_default(this, key), size2 = data2.size;
    data2.set(key, value);
    this.size += data2.size == size2 ? 0 : 1;
    return this;
  }
  var mapCacheSet_default;
  var init_mapCacheSet = __esm({
    "node_modules/lodash-es/_mapCacheSet.js"() {
      init_getMapData();
      mapCacheSet_default = mapCacheSet;
    }
  });

  // node_modules/lodash-es/_MapCache.js
  function MapCache(entries) {
    var index = -1, length = entries == null ? 0 : entries.length;
    this.clear();
    while (++index < length) {
      var entry = entries[index];
      this.set(entry[0], entry[1]);
    }
  }
  var MapCache_default;
  var init_MapCache = __esm({
    "node_modules/lodash-es/_MapCache.js"() {
      init_mapCacheClear();
      init_mapCacheDelete();
      init_mapCacheGet();
      init_mapCacheHas();
      init_mapCacheSet();
      MapCache.prototype.clear = mapCacheClear_default;
      MapCache.prototype["delete"] = mapCacheDelete_default;
      MapCache.prototype.get = mapCacheGet_default;
      MapCache.prototype.has = mapCacheHas_default;
      MapCache.prototype.set = mapCacheSet_default;
      MapCache_default = MapCache;
    }
  });

  // node_modules/lodash-es/_arrayPush.js
  function arrayPush(array, values) {
    var index = -1, length = values.length, offset = array.length;
    while (++index < length) {
      array[offset + index] = values[index];
    }
    return array;
  }
  var arrayPush_default;
  var init_arrayPush = __esm({
    "node_modules/lodash-es/_arrayPush.js"() {
      arrayPush_default = arrayPush;
    }
  });

  // node_modules/lodash-es/_getPrototype.js
  var getPrototype, getPrototype_default;
  var init_getPrototype = __esm({
    "node_modules/lodash-es/_getPrototype.js"() {
      init_overArg();
      getPrototype = overArg_default(Object.getPrototypeOf, Object);
      getPrototype_default = getPrototype;
    }
  });

  // node_modules/lodash-es/isPlainObject.js
  function isPlainObject2(value) {
    if (!isObjectLike_default(value) || baseGetTag_default(value) != objectTag2) {
      return false;
    }
    var proto = getPrototype_default(value);
    if (proto === null) {
      return true;
    }
    var Ctor = hasOwnProperty12.call(proto, "constructor") && proto.constructor;
    return typeof Ctor == "function" && Ctor instanceof Ctor && funcToString3.call(Ctor) == objectCtorString;
  }
  var objectTag2, funcProto3, objectProto12, funcToString3, hasOwnProperty12, objectCtorString, isPlainObject_default;
  var init_isPlainObject = __esm({
    "node_modules/lodash-es/isPlainObject.js"() {
      init_baseGetTag();
      init_getPrototype();
      init_isObjectLike();
      objectTag2 = "[object Object]";
      funcProto3 = Function.prototype;
      objectProto12 = Object.prototype;
      funcToString3 = funcProto3.toString;
      hasOwnProperty12 = objectProto12.hasOwnProperty;
      objectCtorString = funcToString3.call(Object);
      isPlainObject_default = isPlainObject2;
    }
  });

  // node_modules/lodash-es/_stackClear.js
  function stackClear() {
    this.__data__ = new ListCache_default();
    this.size = 0;
  }
  var stackClear_default;
  var init_stackClear = __esm({
    "node_modules/lodash-es/_stackClear.js"() {
      init_ListCache();
      stackClear_default = stackClear;
    }
  });

  // node_modules/lodash-es/_stackDelete.js
  function stackDelete(key) {
    var data2 = this.__data__, result = data2["delete"](key);
    this.size = data2.size;
    return result;
  }
  var stackDelete_default;
  var init_stackDelete = __esm({
    "node_modules/lodash-es/_stackDelete.js"() {
      stackDelete_default = stackDelete;
    }
  });

  // node_modules/lodash-es/_stackGet.js
  function stackGet(key) {
    return this.__data__.get(key);
  }
  var stackGet_default;
  var init_stackGet = __esm({
    "node_modules/lodash-es/_stackGet.js"() {
      stackGet_default = stackGet;
    }
  });

  // node_modules/lodash-es/_stackHas.js
  function stackHas(key) {
    return this.__data__.has(key);
  }
  var stackHas_default;
  var init_stackHas = __esm({
    "node_modules/lodash-es/_stackHas.js"() {
      stackHas_default = stackHas;
    }
  });

  // node_modules/lodash-es/_stackSet.js
  function stackSet(key, value) {
    var data2 = this.__data__;
    if (data2 instanceof ListCache_default) {
      var pairs = data2.__data__;
      if (!Map_default || pairs.length < LARGE_ARRAY_SIZE - 1) {
        pairs.push([key, value]);
        this.size = ++data2.size;
        return this;
      }
      data2 = this.__data__ = new MapCache_default(pairs);
    }
    data2.set(key, value);
    this.size = data2.size;
    return this;
  }
  var LARGE_ARRAY_SIZE, stackSet_default;
  var init_stackSet = __esm({
    "node_modules/lodash-es/_stackSet.js"() {
      init_ListCache();
      init_Map();
      init_MapCache();
      LARGE_ARRAY_SIZE = 200;
      stackSet_default = stackSet;
    }
  });

  // node_modules/lodash-es/_Stack.js
  function Stack(entries) {
    var data2 = this.__data__ = new ListCache_default(entries);
    this.size = data2.size;
  }
  var Stack_default;
  var init_Stack = __esm({
    "node_modules/lodash-es/_Stack.js"() {
      init_ListCache();
      init_stackClear();
      init_stackDelete();
      init_stackGet();
      init_stackHas();
      init_stackSet();
      Stack.prototype.clear = stackClear_default;
      Stack.prototype["delete"] = stackDelete_default;
      Stack.prototype.get = stackGet_default;
      Stack.prototype.has = stackHas_default;
      Stack.prototype.set = stackSet_default;
      Stack_default = Stack;
    }
  });

  // node_modules/lodash-es/_baseAssign.js
  function baseAssign(object, source) {
    return object && copyObject_default(source, keys_default(source), object);
  }
  var baseAssign_default;
  var init_baseAssign = __esm({
    "node_modules/lodash-es/_baseAssign.js"() {
      init_copyObject();
      init_keys();
      baseAssign_default = baseAssign;
    }
  });

  // node_modules/lodash-es/_baseAssignIn.js
  function baseAssignIn(object, source) {
    return object && copyObject_default(source, keysIn_default(source), object);
  }
  var baseAssignIn_default;
  var init_baseAssignIn = __esm({
    "node_modules/lodash-es/_baseAssignIn.js"() {
      init_copyObject();
      init_keysIn();
      baseAssignIn_default = baseAssignIn;
    }
  });

  // node_modules/lodash-es/_cloneBuffer.js
  function cloneBuffer(buffer, isDeep) {
    if (isDeep) {
      return buffer.slice();
    }
    var length = buffer.length, result = allocUnsafe ? allocUnsafe(length) : new buffer.constructor(length);
    buffer.copy(result);
    return result;
  }
  var freeExports3, freeModule3, moduleExports3, Buffer3, allocUnsafe, cloneBuffer_default;
  var init_cloneBuffer = __esm({
    "node_modules/lodash-es/_cloneBuffer.js"() {
      init_root();
      freeExports3 = typeof exports == "object" && exports && !exports.nodeType && exports;
      freeModule3 = freeExports3 && typeof module == "object" && module && !module.nodeType && module;
      moduleExports3 = freeModule3 && freeModule3.exports === freeExports3;
      Buffer3 = moduleExports3 ? root_default.Buffer : void 0;
      allocUnsafe = Buffer3 ? Buffer3.allocUnsafe : void 0;
      cloneBuffer_default = cloneBuffer;
    }
  });

  // node_modules/lodash-es/_arrayFilter.js
  function arrayFilter(array, predicate) {
    var index = -1, length = array == null ? 0 : array.length, resIndex = 0, result = [];
    while (++index < length) {
      var value = array[index];
      if (predicate(value, index, array)) {
        result[resIndex++] = value;
      }
    }
    return result;
  }
  var arrayFilter_default;
  var init_arrayFilter = __esm({
    "node_modules/lodash-es/_arrayFilter.js"() {
      arrayFilter_default = arrayFilter;
    }
  });

  // node_modules/lodash-es/stubArray.js
  function stubArray() {
    return [];
  }
  var stubArray_default;
  var init_stubArray = __esm({
    "node_modules/lodash-es/stubArray.js"() {
      stubArray_default = stubArray;
    }
  });

  // node_modules/lodash-es/_getSymbols.js
  var objectProto13, propertyIsEnumerable2, nativeGetSymbols, getSymbols, getSymbols_default;
  var init_getSymbols = __esm({
    "node_modules/lodash-es/_getSymbols.js"() {
      init_arrayFilter();
      init_stubArray();
      objectProto13 = Object.prototype;
      propertyIsEnumerable2 = objectProto13.propertyIsEnumerable;
      nativeGetSymbols = Object.getOwnPropertySymbols;
      getSymbols = !nativeGetSymbols ? stubArray_default : function(object) {
        if (object == null) {
          return [];
        }
        object = Object(object);
        return arrayFilter_default(nativeGetSymbols(object), function(symbol) {
          return propertyIsEnumerable2.call(object, symbol);
        });
      };
      getSymbols_default = getSymbols;
    }
  });

  // node_modules/lodash-es/_copySymbols.js
  function copySymbols(source, object) {
    return copyObject_default(source, getSymbols_default(source), object);
  }
  var copySymbols_default;
  var init_copySymbols = __esm({
    "node_modules/lodash-es/_copySymbols.js"() {
      init_copyObject();
      init_getSymbols();
      copySymbols_default = copySymbols;
    }
  });

  // node_modules/lodash-es/_getSymbolsIn.js
  var nativeGetSymbols2, getSymbolsIn, getSymbolsIn_default;
  var init_getSymbolsIn = __esm({
    "node_modules/lodash-es/_getSymbolsIn.js"() {
      init_arrayPush();
      init_getPrototype();
      init_getSymbols();
      init_stubArray();
      nativeGetSymbols2 = Object.getOwnPropertySymbols;
      getSymbolsIn = !nativeGetSymbols2 ? stubArray_default : function(object) {
        var result = [];
        while (object) {
          arrayPush_default(result, getSymbols_default(object));
          object = getPrototype_default(object);
        }
        return result;
      };
      getSymbolsIn_default = getSymbolsIn;
    }
  });

  // node_modules/lodash-es/_copySymbolsIn.js
  function copySymbolsIn(source, object) {
    return copyObject_default(source, getSymbolsIn_default(source), object);
  }
  var copySymbolsIn_default;
  var init_copySymbolsIn = __esm({
    "node_modules/lodash-es/_copySymbolsIn.js"() {
      init_copyObject();
      init_getSymbolsIn();
      copySymbolsIn_default = copySymbolsIn;
    }
  });

  // node_modules/lodash-es/_baseGetAllKeys.js
  function baseGetAllKeys(object, keysFunc, symbolsFunc) {
    var result = keysFunc(object);
    return isArray_default(object) ? result : arrayPush_default(result, symbolsFunc(object));
  }
  var baseGetAllKeys_default;
  var init_baseGetAllKeys = __esm({
    "node_modules/lodash-es/_baseGetAllKeys.js"() {
      init_arrayPush();
      init_isArray();
      baseGetAllKeys_default = baseGetAllKeys;
    }
  });

  // node_modules/lodash-es/_getAllKeys.js
  function getAllKeys(object) {
    return baseGetAllKeys_default(object, keys_default, getSymbols_default);
  }
  var getAllKeys_default;
  var init_getAllKeys = __esm({
    "node_modules/lodash-es/_getAllKeys.js"() {
      init_baseGetAllKeys();
      init_getSymbols();
      init_keys();
      getAllKeys_default = getAllKeys;
    }
  });

  // node_modules/lodash-es/_getAllKeysIn.js
  function getAllKeysIn(object) {
    return baseGetAllKeys_default(object, keysIn_default, getSymbolsIn_default);
  }
  var getAllKeysIn_default;
  var init_getAllKeysIn = __esm({
    "node_modules/lodash-es/_getAllKeysIn.js"() {
      init_baseGetAllKeys();
      init_getSymbolsIn();
      init_keysIn();
      getAllKeysIn_default = getAllKeysIn;
    }
  });

  // node_modules/lodash-es/_DataView.js
  var DataView, DataView_default;
  var init_DataView = __esm({
    "node_modules/lodash-es/_DataView.js"() {
      init_getNative();
      init_root();
      DataView = getNative_default(root_default, "DataView");
      DataView_default = DataView;
    }
  });

  // node_modules/lodash-es/_Promise.js
  var Promise2, Promise_default;
  var init_Promise = __esm({
    "node_modules/lodash-es/_Promise.js"() {
      init_getNative();
      init_root();
      Promise2 = getNative_default(root_default, "Promise");
      Promise_default = Promise2;
    }
  });

  // node_modules/lodash-es/_Set.js
  var Set2, Set_default;
  var init_Set = __esm({
    "node_modules/lodash-es/_Set.js"() {
      init_getNative();
      init_root();
      Set2 = getNative_default(root_default, "Set");
      Set_default = Set2;
    }
  });

  // node_modules/lodash-es/_getTag.js
  var mapTag2, objectTag3, promiseTag, setTag2, weakMapTag2, dataViewTag2, dataViewCtorString, mapCtorString, promiseCtorString, setCtorString, weakMapCtorString, getTag, getTag_default;
  var init_getTag = __esm({
    "node_modules/lodash-es/_getTag.js"() {
      init_DataView();
      init_Map();
      init_Promise();
      init_Set();
      init_WeakMap();
      init_baseGetTag();
      init_toSource();
      mapTag2 = "[object Map]";
      objectTag3 = "[object Object]";
      promiseTag = "[object Promise]";
      setTag2 = "[object Set]";
      weakMapTag2 = "[object WeakMap]";
      dataViewTag2 = "[object DataView]";
      dataViewCtorString = toSource_default(DataView_default);
      mapCtorString = toSource_default(Map_default);
      promiseCtorString = toSource_default(Promise_default);
      setCtorString = toSource_default(Set_default);
      weakMapCtorString = toSource_default(WeakMap_default);
      getTag = baseGetTag_default;
      if (DataView_default && getTag(new DataView_default(new ArrayBuffer(1))) != dataViewTag2 || Map_default && getTag(new Map_default()) != mapTag2 || Promise_default && getTag(Promise_default.resolve()) != promiseTag || Set_default && getTag(new Set_default()) != setTag2 || WeakMap_default && getTag(new WeakMap_default()) != weakMapTag2) {
        getTag = function(value) {
          var result = baseGetTag_default(value), Ctor = result == objectTag3 ? value.constructor : void 0, ctorString = Ctor ? toSource_default(Ctor) : "";
          if (ctorString) {
            switch (ctorString) {
              case dataViewCtorString:
                return dataViewTag2;
              case mapCtorString:
                return mapTag2;
              case promiseCtorString:
                return promiseTag;
              case setCtorString:
                return setTag2;
              case weakMapCtorString:
                return weakMapTag2;
            }
          }
          return result;
        };
      }
      getTag_default = getTag;
    }
  });

  // node_modules/lodash-es/_initCloneArray.js
  function initCloneArray(array) {
    var length = array.length, result = new array.constructor(length);
    if (length && typeof array[0] == "string" && hasOwnProperty13.call(array, "index")) {
      result.index = array.index;
      result.input = array.input;
    }
    return result;
  }
  var objectProto14, hasOwnProperty13, initCloneArray_default;
  var init_initCloneArray = __esm({
    "node_modules/lodash-es/_initCloneArray.js"() {
      objectProto14 = Object.prototype;
      hasOwnProperty13 = objectProto14.hasOwnProperty;
      initCloneArray_default = initCloneArray;
    }
  });

  // node_modules/lodash-es/_Uint8Array.js
  var Uint8Array2, Uint8Array_default;
  var init_Uint8Array = __esm({
    "node_modules/lodash-es/_Uint8Array.js"() {
      init_root();
      Uint8Array2 = root_default.Uint8Array;
      Uint8Array_default = Uint8Array2;
    }
  });

  // node_modules/lodash-es/_cloneArrayBuffer.js
  function cloneArrayBuffer(arrayBuffer) {
    var result = new arrayBuffer.constructor(arrayBuffer.byteLength);
    new Uint8Array_default(result).set(new Uint8Array_default(arrayBuffer));
    return result;
  }
  var cloneArrayBuffer_default;
  var init_cloneArrayBuffer = __esm({
    "node_modules/lodash-es/_cloneArrayBuffer.js"() {
      init_Uint8Array();
      cloneArrayBuffer_default = cloneArrayBuffer;
    }
  });

  // node_modules/lodash-es/_cloneDataView.js
  function cloneDataView(dataView, isDeep) {
    var buffer = isDeep ? cloneArrayBuffer_default(dataView.buffer) : dataView.buffer;
    return new dataView.constructor(buffer, dataView.byteOffset, dataView.byteLength);
  }
  var cloneDataView_default;
  var init_cloneDataView = __esm({
    "node_modules/lodash-es/_cloneDataView.js"() {
      init_cloneArrayBuffer();
      cloneDataView_default = cloneDataView;
    }
  });

  // node_modules/lodash-es/_cloneRegExp.js
  function cloneRegExp(regexp) {
    var result = new regexp.constructor(regexp.source, reFlags.exec(regexp));
    result.lastIndex = regexp.lastIndex;
    return result;
  }
  var reFlags, cloneRegExp_default;
  var init_cloneRegExp = __esm({
    "node_modules/lodash-es/_cloneRegExp.js"() {
      reFlags = /\w*$/;
      cloneRegExp_default = cloneRegExp;
    }
  });

  // node_modules/lodash-es/_cloneSymbol.js
  function cloneSymbol(symbol) {
    return symbolValueOf ? Object(symbolValueOf.call(symbol)) : {};
  }
  var symbolProto, symbolValueOf, cloneSymbol_default;
  var init_cloneSymbol = __esm({
    "node_modules/lodash-es/_cloneSymbol.js"() {
      init_Symbol();
      symbolProto = Symbol_default ? Symbol_default.prototype : void 0;
      symbolValueOf = symbolProto ? symbolProto.valueOf : void 0;
      cloneSymbol_default = cloneSymbol;
    }
  });

  // node_modules/lodash-es/_cloneTypedArray.js
  function cloneTypedArray(typedArray, isDeep) {
    var buffer = isDeep ? cloneArrayBuffer_default(typedArray.buffer) : typedArray.buffer;
    return new typedArray.constructor(buffer, typedArray.byteOffset, typedArray.length);
  }
  var cloneTypedArray_default;
  var init_cloneTypedArray = __esm({
    "node_modules/lodash-es/_cloneTypedArray.js"() {
      init_cloneArrayBuffer();
      cloneTypedArray_default = cloneTypedArray;
    }
  });

  // node_modules/lodash-es/_initCloneByTag.js
  function initCloneByTag(object, tag, isDeep) {
    var Ctor = object.constructor;
    switch (tag) {
      case arrayBufferTag2:
        return cloneArrayBuffer_default(object);
      case boolTag2:
      case dateTag2:
        return new Ctor(+object);
      case dataViewTag3:
        return cloneDataView_default(object, isDeep);
      case float32Tag2:
      case float64Tag2:
      case int8Tag2:
      case int16Tag2:
      case int32Tag2:
      case uint8Tag2:
      case uint8ClampedTag2:
      case uint16Tag2:
      case uint32Tag2:
        return cloneTypedArray_default(object, isDeep);
      case mapTag3:
        return new Ctor();
      case numberTag2:
      case stringTag2:
        return new Ctor(object);
      case regexpTag2:
        return cloneRegExp_default(object);
      case setTag3:
        return new Ctor();
      case symbolTag:
        return cloneSymbol_default(object);
    }
  }
  var boolTag2, dateTag2, mapTag3, numberTag2, regexpTag2, setTag3, stringTag2, symbolTag, arrayBufferTag2, dataViewTag3, float32Tag2, float64Tag2, int8Tag2, int16Tag2, int32Tag2, uint8Tag2, uint8ClampedTag2, uint16Tag2, uint32Tag2, initCloneByTag_default;
  var init_initCloneByTag = __esm({
    "node_modules/lodash-es/_initCloneByTag.js"() {
      init_cloneArrayBuffer();
      init_cloneDataView();
      init_cloneRegExp();
      init_cloneSymbol();
      init_cloneTypedArray();
      boolTag2 = "[object Boolean]";
      dateTag2 = "[object Date]";
      mapTag3 = "[object Map]";
      numberTag2 = "[object Number]";
      regexpTag2 = "[object RegExp]";
      setTag3 = "[object Set]";
      stringTag2 = "[object String]";
      symbolTag = "[object Symbol]";
      arrayBufferTag2 = "[object ArrayBuffer]";
      dataViewTag3 = "[object DataView]";
      float32Tag2 = "[object Float32Array]";
      float64Tag2 = "[object Float64Array]";
      int8Tag2 = "[object Int8Array]";
      int16Tag2 = "[object Int16Array]";
      int32Tag2 = "[object Int32Array]";
      uint8Tag2 = "[object Uint8Array]";
      uint8ClampedTag2 = "[object Uint8ClampedArray]";
      uint16Tag2 = "[object Uint16Array]";
      uint32Tag2 = "[object Uint32Array]";
      initCloneByTag_default = initCloneByTag;
    }
  });

  // node_modules/lodash-es/_initCloneObject.js
  function initCloneObject(object) {
    return typeof object.constructor == "function" && !isPrototype_default(object) ? baseCreate_default(getPrototype_default(object)) : {};
  }
  var initCloneObject_default;
  var init_initCloneObject = __esm({
    "node_modules/lodash-es/_initCloneObject.js"() {
      init_baseCreate();
      init_getPrototype();
      init_isPrototype();
      initCloneObject_default = initCloneObject;
    }
  });

  // node_modules/lodash-es/_baseIsMap.js
  function baseIsMap(value) {
    return isObjectLike_default(value) && getTag_default(value) == mapTag4;
  }
  var mapTag4, baseIsMap_default;
  var init_baseIsMap = __esm({
    "node_modules/lodash-es/_baseIsMap.js"() {
      init_getTag();
      init_isObjectLike();
      mapTag4 = "[object Map]";
      baseIsMap_default = baseIsMap;
    }
  });

  // node_modules/lodash-es/isMap.js
  var nodeIsMap, isMap2, isMap_default;
  var init_isMap = __esm({
    "node_modules/lodash-es/isMap.js"() {
      init_baseIsMap();
      init_baseUnary();
      init_nodeUtil();
      nodeIsMap = nodeUtil_default && nodeUtil_default.isMap;
      isMap2 = nodeIsMap ? baseUnary_default(nodeIsMap) : baseIsMap_default;
      isMap_default = isMap2;
    }
  });

  // node_modules/lodash-es/_baseIsSet.js
  function baseIsSet(value) {
    return isObjectLike_default(value) && getTag_default(value) == setTag4;
  }
  var setTag4, baseIsSet_default;
  var init_baseIsSet = __esm({
    "node_modules/lodash-es/_baseIsSet.js"() {
      init_getTag();
      init_isObjectLike();
      setTag4 = "[object Set]";
      baseIsSet_default = baseIsSet;
    }
  });

  // node_modules/lodash-es/isSet.js
  var nodeIsSet, isSet, isSet_default;
  var init_isSet = __esm({
    "node_modules/lodash-es/isSet.js"() {
      init_baseIsSet();
      init_baseUnary();
      init_nodeUtil();
      nodeIsSet = nodeUtil_default && nodeUtil_default.isSet;
      isSet = nodeIsSet ? baseUnary_default(nodeIsSet) : baseIsSet_default;
      isSet_default = isSet;
    }
  });

  // node_modules/lodash-es/_baseClone.js
  function baseClone(value, bitmask, customizer, key, object, stack) {
    var result, isDeep = bitmask & CLONE_DEEP_FLAG, isFlat = bitmask & CLONE_FLAT_FLAG, isFull = bitmask & CLONE_SYMBOLS_FLAG;
    if (customizer) {
      result = object ? customizer(value, key, object, stack) : customizer(value);
    }
    if (result !== void 0) {
      return result;
    }
    if (!isObject_default(value)) {
      return value;
    }
    var isArr = isArray_default(value);
    if (isArr) {
      result = initCloneArray_default(value);
      if (!isDeep) {
        return copyArray_default(value, result);
      }
    } else {
      var tag = getTag_default(value), isFunc = tag == funcTag3 || tag == genTag2;
      if (isBuffer_default(value)) {
        return cloneBuffer_default(value, isDeep);
      }
      if (tag == objectTag4 || tag == argsTag3 || isFunc && !object) {
        result = isFlat || isFunc ? {} : initCloneObject_default(value);
        if (!isDeep) {
          return isFlat ? copySymbolsIn_default(value, baseAssignIn_default(result, value)) : copySymbols_default(value, baseAssign_default(result, value));
        }
      } else {
        if (!cloneableTags[tag]) {
          return object ? value : {};
        }
        result = initCloneByTag_default(value, tag, isDeep);
      }
    }
    stack || (stack = new Stack_default());
    var stacked = stack.get(value);
    if (stacked) {
      return stacked;
    }
    stack.set(value, result);
    if (isSet_default(value)) {
      value.forEach(function(subValue) {
        result.add(baseClone(subValue, bitmask, customizer, subValue, value, stack));
      });
    } else if (isMap_default(value)) {
      value.forEach(function(subValue, key2) {
        result.set(key2, baseClone(subValue, bitmask, customizer, key2, value, stack));
      });
    }
    var keysFunc = isFull ? isFlat ? getAllKeysIn_default : getAllKeys_default : isFlat ? keysIn_default : keys_default;
    var props = isArr ? void 0 : keysFunc(value);
    arrayEach_default(props || value, function(subValue, key2) {
      if (props) {
        key2 = subValue;
        subValue = value[key2];
      }
      assignValue_default(result, key2, baseClone(subValue, bitmask, customizer, key2, value, stack));
    });
    return result;
  }
  var CLONE_DEEP_FLAG, CLONE_FLAT_FLAG, CLONE_SYMBOLS_FLAG, argsTag3, arrayTag2, boolTag3, dateTag3, errorTag2, funcTag3, genTag2, mapTag5, numberTag3, objectTag4, regexpTag3, setTag5, stringTag3, symbolTag2, weakMapTag3, arrayBufferTag3, dataViewTag4, float32Tag3, float64Tag3, int8Tag3, int16Tag3, int32Tag3, uint8Tag3, uint8ClampedTag3, uint16Tag3, uint32Tag3, cloneableTags, baseClone_default;
  var init_baseClone = __esm({
    "node_modules/lodash-es/_baseClone.js"() {
      init_Stack();
      init_arrayEach();
      init_assignValue();
      init_baseAssign();
      init_baseAssignIn();
      init_cloneBuffer();
      init_copyArray();
      init_copySymbols();
      init_copySymbolsIn();
      init_getAllKeys();
      init_getAllKeysIn();
      init_getTag();
      init_initCloneArray();
      init_initCloneByTag();
      init_initCloneObject();
      init_isArray();
      init_isBuffer();
      init_isMap();
      init_isObject();
      init_isSet();
      init_keys();
      init_keysIn();
      CLONE_DEEP_FLAG = 1;
      CLONE_FLAT_FLAG = 2;
      CLONE_SYMBOLS_FLAG = 4;
      argsTag3 = "[object Arguments]";
      arrayTag2 = "[object Array]";
      boolTag3 = "[object Boolean]";
      dateTag3 = "[object Date]";
      errorTag2 = "[object Error]";
      funcTag3 = "[object Function]";
      genTag2 = "[object GeneratorFunction]";
      mapTag5 = "[object Map]";
      numberTag3 = "[object Number]";
      objectTag4 = "[object Object]";
      regexpTag3 = "[object RegExp]";
      setTag5 = "[object Set]";
      stringTag3 = "[object String]";
      symbolTag2 = "[object Symbol]";
      weakMapTag3 = "[object WeakMap]";
      arrayBufferTag3 = "[object ArrayBuffer]";
      dataViewTag4 = "[object DataView]";
      float32Tag3 = "[object Float32Array]";
      float64Tag3 = "[object Float64Array]";
      int8Tag3 = "[object Int8Array]";
      int16Tag3 = "[object Int16Array]";
      int32Tag3 = "[object Int32Array]";
      uint8Tag3 = "[object Uint8Array]";
      uint8ClampedTag3 = "[object Uint8ClampedArray]";
      uint16Tag3 = "[object Uint16Array]";
      uint32Tag3 = "[object Uint32Array]";
      cloneableTags = {};
      cloneableTags[argsTag3] = cloneableTags[arrayTag2] = cloneableTags[arrayBufferTag3] = cloneableTags[dataViewTag4] = cloneableTags[boolTag3] = cloneableTags[dateTag3] = cloneableTags[float32Tag3] = cloneableTags[float64Tag3] = cloneableTags[int8Tag3] = cloneableTags[int16Tag3] = cloneableTags[int32Tag3] = cloneableTags[mapTag5] = cloneableTags[numberTag3] = cloneableTags[objectTag4] = cloneableTags[regexpTag3] = cloneableTags[setTag5] = cloneableTags[stringTag3] = cloneableTags[symbolTag2] = cloneableTags[uint8Tag3] = cloneableTags[uint8ClampedTag3] = cloneableTags[uint16Tag3] = cloneableTags[uint32Tag3] = true;
      cloneableTags[errorTag2] = cloneableTags[funcTag3] = cloneableTags[weakMapTag3] = false;
      baseClone_default = baseClone;
    }
  });

  // node_modules/lodash-es/cloneDeep.js
  function cloneDeep(value) {
    return baseClone_default(value, CLONE_DEEP_FLAG2 | CLONE_SYMBOLS_FLAG2);
  }
  var CLONE_DEEP_FLAG2, CLONE_SYMBOLS_FLAG2, cloneDeep_default;
  var init_cloneDeep = __esm({
    "node_modules/lodash-es/cloneDeep.js"() {
      init_baseClone();
      CLONE_DEEP_FLAG2 = 1;
      CLONE_SYMBOLS_FLAG2 = 4;
      cloneDeep_default = cloneDeep;
    }
  });

  // node_modules/lodash-es/_setCacheAdd.js
  function setCacheAdd(value) {
    this.__data__.set(value, HASH_UNDEFINED3);
    return this;
  }
  var HASH_UNDEFINED3, setCacheAdd_default;
  var init_setCacheAdd = __esm({
    "node_modules/lodash-es/_setCacheAdd.js"() {
      HASH_UNDEFINED3 = "__lodash_hash_undefined__";
      setCacheAdd_default = setCacheAdd;
    }
  });

  // node_modules/lodash-es/_setCacheHas.js
  function setCacheHas(value) {
    return this.__data__.has(value);
  }
  var setCacheHas_default;
  var init_setCacheHas = __esm({
    "node_modules/lodash-es/_setCacheHas.js"() {
      setCacheHas_default = setCacheHas;
    }
  });

  // node_modules/lodash-es/_SetCache.js
  function SetCache(values) {
    var index = -1, length = values == null ? 0 : values.length;
    this.__data__ = new MapCache_default();
    while (++index < length) {
      this.add(values[index]);
    }
  }
  var SetCache_default;
  var init_SetCache = __esm({
    "node_modules/lodash-es/_SetCache.js"() {
      init_MapCache();
      init_setCacheAdd();
      init_setCacheHas();
      SetCache.prototype.add = SetCache.prototype.push = setCacheAdd_default;
      SetCache.prototype.has = setCacheHas_default;
      SetCache_default = SetCache;
    }
  });

  // node_modules/lodash-es/_arraySome.js
  function arraySome(array, predicate) {
    var index = -1, length = array == null ? 0 : array.length;
    while (++index < length) {
      if (predicate(array[index], index, array)) {
        return true;
      }
    }
    return false;
  }
  var arraySome_default;
  var init_arraySome = __esm({
    "node_modules/lodash-es/_arraySome.js"() {
      arraySome_default = arraySome;
    }
  });

  // node_modules/lodash-es/_cacheHas.js
  function cacheHas(cache, key) {
    return cache.has(key);
  }
  var cacheHas_default;
  var init_cacheHas = __esm({
    "node_modules/lodash-es/_cacheHas.js"() {
      cacheHas_default = cacheHas;
    }
  });

  // node_modules/lodash-es/_equalArrays.js
  function equalArrays(array, other, bitmask, customizer, equalFunc, stack) {
    var isPartial = bitmask & COMPARE_PARTIAL_FLAG, arrLength = array.length, othLength = other.length;
    if (arrLength != othLength && !(isPartial && othLength > arrLength)) {
      return false;
    }
    var arrStacked = stack.get(array);
    var othStacked = stack.get(other);
    if (arrStacked && othStacked) {
      return arrStacked == other && othStacked == array;
    }
    var index = -1, result = true, seen = bitmask & COMPARE_UNORDERED_FLAG ? new SetCache_default() : void 0;
    stack.set(array, other);
    stack.set(other, array);
    while (++index < arrLength) {
      var arrValue = array[index], othValue = other[index];
      if (customizer) {
        var compared = isPartial ? customizer(othValue, arrValue, index, other, array, stack) : customizer(arrValue, othValue, index, array, other, stack);
      }
      if (compared !== void 0) {
        if (compared) {
          continue;
        }
        result = false;
        break;
      }
      if (seen) {
        if (!arraySome_default(other, function(othValue2, othIndex) {
          if (!cacheHas_default(seen, othIndex) && (arrValue === othValue2 || equalFunc(arrValue, othValue2, bitmask, customizer, stack))) {
            return seen.push(othIndex);
          }
        })) {
          result = false;
          break;
        }
      } else if (!(arrValue === othValue || equalFunc(arrValue, othValue, bitmask, customizer, stack))) {
        result = false;
        break;
      }
    }
    stack["delete"](array);
    stack["delete"](other);
    return result;
  }
  var COMPARE_PARTIAL_FLAG, COMPARE_UNORDERED_FLAG, equalArrays_default;
  var init_equalArrays = __esm({
    "node_modules/lodash-es/_equalArrays.js"() {
      init_SetCache();
      init_arraySome();
      init_cacheHas();
      COMPARE_PARTIAL_FLAG = 1;
      COMPARE_UNORDERED_FLAG = 2;
      equalArrays_default = equalArrays;
    }
  });

  // node_modules/lodash-es/_mapToArray.js
  function mapToArray(map) {
    var index = -1, result = Array(map.size);
    map.forEach(function(value, key) {
      result[++index] = [key, value];
    });
    return result;
  }
  var mapToArray_default;
  var init_mapToArray = __esm({
    "node_modules/lodash-es/_mapToArray.js"() {
      mapToArray_default = mapToArray;
    }
  });

  // node_modules/lodash-es/_setToArray.js
  function setToArray(set3) {
    var index = -1, result = Array(set3.size);
    set3.forEach(function(value) {
      result[++index] = value;
    });
    return result;
  }
  var setToArray_default;
  var init_setToArray = __esm({
    "node_modules/lodash-es/_setToArray.js"() {
      setToArray_default = setToArray;
    }
  });

  // node_modules/lodash-es/_equalByTag.js
  function equalByTag(object, other, tag, bitmask, customizer, equalFunc, stack) {
    switch (tag) {
      case dataViewTag5:
        if (object.byteLength != other.byteLength || object.byteOffset != other.byteOffset) {
          return false;
        }
        object = object.buffer;
        other = other.buffer;
      case arrayBufferTag4:
        if (object.byteLength != other.byteLength || !equalFunc(new Uint8Array_default(object), new Uint8Array_default(other))) {
          return false;
        }
        return true;
      case boolTag4:
      case dateTag4:
      case numberTag4:
        return eq_default(+object, +other);
      case errorTag3:
        return object.name == other.name && object.message == other.message;
      case regexpTag4:
      case stringTag4:
        return object == other + "";
      case mapTag6:
        var convert = mapToArray_default;
      case setTag6:
        var isPartial = bitmask & COMPARE_PARTIAL_FLAG2;
        convert || (convert = setToArray_default);
        if (object.size != other.size && !isPartial) {
          return false;
        }
        var stacked = stack.get(object);
        if (stacked) {
          return stacked == other;
        }
        bitmask |= COMPARE_UNORDERED_FLAG2;
        stack.set(object, other);
        var result = equalArrays_default(convert(object), convert(other), bitmask, customizer, equalFunc, stack);
        stack["delete"](object);
        return result;
      case symbolTag3:
        if (symbolValueOf2) {
          return symbolValueOf2.call(object) == symbolValueOf2.call(other);
        }
    }
    return false;
  }
  var COMPARE_PARTIAL_FLAG2, COMPARE_UNORDERED_FLAG2, boolTag4, dateTag4, errorTag3, mapTag6, numberTag4, regexpTag4, setTag6, stringTag4, symbolTag3, arrayBufferTag4, dataViewTag5, symbolProto2, symbolValueOf2, equalByTag_default;
  var init_equalByTag = __esm({
    "node_modules/lodash-es/_equalByTag.js"() {
      init_Symbol();
      init_Uint8Array();
      init_eq();
      init_equalArrays();
      init_mapToArray();
      init_setToArray();
      COMPARE_PARTIAL_FLAG2 = 1;
      COMPARE_UNORDERED_FLAG2 = 2;
      boolTag4 = "[object Boolean]";
      dateTag4 = "[object Date]";
      errorTag3 = "[object Error]";
      mapTag6 = "[object Map]";
      numberTag4 = "[object Number]";
      regexpTag4 = "[object RegExp]";
      setTag6 = "[object Set]";
      stringTag4 = "[object String]";
      symbolTag3 = "[object Symbol]";
      arrayBufferTag4 = "[object ArrayBuffer]";
      dataViewTag5 = "[object DataView]";
      symbolProto2 = Symbol_default ? Symbol_default.prototype : void 0;
      symbolValueOf2 = symbolProto2 ? symbolProto2.valueOf : void 0;
      equalByTag_default = equalByTag;
    }
  });

  // node_modules/lodash-es/_equalObjects.js
  function equalObjects(object, other, bitmask, customizer, equalFunc, stack) {
    var isPartial = bitmask & COMPARE_PARTIAL_FLAG3, objProps = getAllKeys_default(object), objLength = objProps.length, othProps = getAllKeys_default(other), othLength = othProps.length;
    if (objLength != othLength && !isPartial) {
      return false;
    }
    var index = objLength;
    while (index--) {
      var key = objProps[index];
      if (!(isPartial ? key in other : hasOwnProperty14.call(other, key))) {
        return false;
      }
    }
    var objStacked = stack.get(object);
    var othStacked = stack.get(other);
    if (objStacked && othStacked) {
      return objStacked == other && othStacked == object;
    }
    var result = true;
    stack.set(object, other);
    stack.set(other, object);
    var skipCtor = isPartial;
    while (++index < objLength) {
      key = objProps[index];
      var objValue = object[key], othValue = other[key];
      if (customizer) {
        var compared = isPartial ? customizer(othValue, objValue, key, other, object, stack) : customizer(objValue, othValue, key, object, other, stack);
      }
      if (!(compared === void 0 ? objValue === othValue || equalFunc(objValue, othValue, bitmask, customizer, stack) : compared)) {
        result = false;
        break;
      }
      skipCtor || (skipCtor = key == "constructor");
    }
    if (result && !skipCtor) {
      var objCtor = object.constructor, othCtor = other.constructor;
      if (objCtor != othCtor && ("constructor" in object && "constructor" in other) && !(typeof objCtor == "function" && objCtor instanceof objCtor && typeof othCtor == "function" && othCtor instanceof othCtor)) {
        result = false;
      }
    }
    stack["delete"](object);
    stack["delete"](other);
    return result;
  }
  var COMPARE_PARTIAL_FLAG3, objectProto15, hasOwnProperty14, equalObjects_default;
  var init_equalObjects = __esm({
    "node_modules/lodash-es/_equalObjects.js"() {
      init_getAllKeys();
      COMPARE_PARTIAL_FLAG3 = 1;
      objectProto15 = Object.prototype;
      hasOwnProperty14 = objectProto15.hasOwnProperty;
      equalObjects_default = equalObjects;
    }
  });

  // node_modules/lodash-es/_baseIsEqualDeep.js
  function baseIsEqualDeep(object, other, bitmask, customizer, equalFunc, stack) {
    var objIsArr = isArray_default(object), othIsArr = isArray_default(other), objTag = objIsArr ? arrayTag3 : getTag_default(object), othTag = othIsArr ? arrayTag3 : getTag_default(other);
    objTag = objTag == argsTag4 ? objectTag5 : objTag;
    othTag = othTag == argsTag4 ? objectTag5 : othTag;
    var objIsObj = objTag == objectTag5, othIsObj = othTag == objectTag5, isSameTag = objTag == othTag;
    if (isSameTag && isBuffer_default(object)) {
      if (!isBuffer_default(other)) {
        return false;
      }
      objIsArr = true;
      objIsObj = false;
    }
    if (isSameTag && !objIsObj) {
      stack || (stack = new Stack_default());
      return objIsArr || isTypedArray_default(object) ? equalArrays_default(object, other, bitmask, customizer, equalFunc, stack) : equalByTag_default(object, other, objTag, bitmask, customizer, equalFunc, stack);
    }
    if (!(bitmask & COMPARE_PARTIAL_FLAG4)) {
      var objIsWrapped = objIsObj && hasOwnProperty15.call(object, "__wrapped__"), othIsWrapped = othIsObj && hasOwnProperty15.call(other, "__wrapped__");
      if (objIsWrapped || othIsWrapped) {
        var objUnwrapped = objIsWrapped ? object.value() : object, othUnwrapped = othIsWrapped ? other.value() : other;
        stack || (stack = new Stack_default());
        return equalFunc(objUnwrapped, othUnwrapped, bitmask, customizer, stack);
      }
    }
    if (!isSameTag) {
      return false;
    }
    stack || (stack = new Stack_default());
    return equalObjects_default(object, other, bitmask, customizer, equalFunc, stack);
  }
  var COMPARE_PARTIAL_FLAG4, argsTag4, arrayTag3, objectTag5, objectProto16, hasOwnProperty15, baseIsEqualDeep_default;
  var init_baseIsEqualDeep = __esm({
    "node_modules/lodash-es/_baseIsEqualDeep.js"() {
      init_Stack();
      init_equalArrays();
      init_equalByTag();
      init_equalObjects();
      init_getTag();
      init_isArray();
      init_isBuffer();
      init_isTypedArray();
      COMPARE_PARTIAL_FLAG4 = 1;
      argsTag4 = "[object Arguments]";
      arrayTag3 = "[object Array]";
      objectTag5 = "[object Object]";
      objectProto16 = Object.prototype;
      hasOwnProperty15 = objectProto16.hasOwnProperty;
      baseIsEqualDeep_default = baseIsEqualDeep;
    }
  });

  // node_modules/lodash-es/_baseIsEqual.js
  function baseIsEqual(value, other, bitmask, customizer, stack) {
    if (value === other) {
      return true;
    }
    if (value == null || other == null || !isObjectLike_default(value) && !isObjectLike_default(other)) {
      return value !== value && other !== other;
    }
    return baseIsEqualDeep_default(value, other, bitmask, customizer, baseIsEqual, stack);
  }
  var baseIsEqual_default;
  var init_baseIsEqual = __esm({
    "node_modules/lodash-es/_baseIsEqual.js"() {
      init_baseIsEqualDeep();
      init_isObjectLike();
      baseIsEqual_default = baseIsEqual;
    }
  });

  // node_modules/lodash-es/_createBaseFor.js
  function createBaseFor(fromRight) {
    return function(object, iteratee, keysFunc) {
      var index = -1, iterable = Object(object), props = keysFunc(object), length = props.length;
      while (length--) {
        var key = props[fromRight ? length : ++index];
        if (iteratee(iterable[key], key, iterable) === false) {
          break;
        }
      }
      return object;
    };
  }
  var createBaseFor_default;
  var init_createBaseFor = __esm({
    "node_modules/lodash-es/_createBaseFor.js"() {
      createBaseFor_default = createBaseFor;
    }
  });

  // node_modules/lodash-es/_baseFor.js
  var baseFor, baseFor_default;
  var init_baseFor = __esm({
    "node_modules/lodash-es/_baseFor.js"() {
      init_createBaseFor();
      baseFor = createBaseFor_default();
      baseFor_default = baseFor;
    }
  });

  // node_modules/lodash-es/_assignMergeValue.js
  function assignMergeValue(object, key, value) {
    if (value !== void 0 && !eq_default(object[key], value) || value === void 0 && !(key in object)) {
      baseAssignValue_default(object, key, value);
    }
  }
  var assignMergeValue_default;
  var init_assignMergeValue = __esm({
    "node_modules/lodash-es/_assignMergeValue.js"() {
      init_baseAssignValue();
      init_eq();
      assignMergeValue_default = assignMergeValue;
    }
  });

  // node_modules/lodash-es/isArrayLikeObject.js
  function isArrayLikeObject(value) {
    return isObjectLike_default(value) && isArrayLike_default(value);
  }
  var isArrayLikeObject_default;
  var init_isArrayLikeObject = __esm({
    "node_modules/lodash-es/isArrayLikeObject.js"() {
      init_isArrayLike();
      init_isObjectLike();
      isArrayLikeObject_default = isArrayLikeObject;
    }
  });

  // node_modules/lodash-es/_safeGet.js
  function safeGet(object, key) {
    if (key === "constructor" && typeof object[key] === "function") {
      return;
    }
    if (key == "__proto__") {
      return;
    }
    return object[key];
  }
  var safeGet_default;
  var init_safeGet = __esm({
    "node_modules/lodash-es/_safeGet.js"() {
      safeGet_default = safeGet;
    }
  });

  // node_modules/lodash-es/toPlainObject.js
  function toPlainObject(value) {
    return copyObject_default(value, keysIn_default(value));
  }
  var toPlainObject_default;
  var init_toPlainObject = __esm({
    "node_modules/lodash-es/toPlainObject.js"() {
      init_copyObject();
      init_keysIn();
      toPlainObject_default = toPlainObject;
    }
  });

  // node_modules/lodash-es/_baseMergeDeep.js
  function baseMergeDeep(object, source, key, srcIndex, mergeFunc, customizer, stack) {
    var objValue = safeGet_default(object, key), srcValue = safeGet_default(source, key), stacked = stack.get(srcValue);
    if (stacked) {
      assignMergeValue_default(object, key, stacked);
      return;
    }
    var newValue = customizer ? customizer(objValue, srcValue, key + "", object, source, stack) : void 0;
    var isCommon = newValue === void 0;
    if (isCommon) {
      var isArr = isArray_default(srcValue), isBuff = !isArr && isBuffer_default(srcValue), isTyped = !isArr && !isBuff && isTypedArray_default(srcValue);
      newValue = srcValue;
      if (isArr || isBuff || isTyped) {
        if (isArray_default(objValue)) {
          newValue = objValue;
        } else if (isArrayLikeObject_default(objValue)) {
          newValue = copyArray_default(objValue);
        } else if (isBuff) {
          isCommon = false;
          newValue = cloneBuffer_default(srcValue, true);
        } else if (isTyped) {
          isCommon = false;
          newValue = cloneTypedArray_default(srcValue, true);
        } else {
          newValue = [];
        }
      } else if (isPlainObject_default(srcValue) || isArguments_default(srcValue)) {
        newValue = objValue;
        if (isArguments_default(objValue)) {
          newValue = toPlainObject_default(objValue);
        } else if (!isObject_default(objValue) || isFunction_default(objValue)) {
          newValue = initCloneObject_default(srcValue);
        }
      } else {
        isCommon = false;
      }
    }
    if (isCommon) {
      stack.set(srcValue, newValue);
      mergeFunc(newValue, srcValue, srcIndex, customizer, stack);
      stack["delete"](srcValue);
    }
    assignMergeValue_default(object, key, newValue);
  }
  var baseMergeDeep_default;
  var init_baseMergeDeep = __esm({
    "node_modules/lodash-es/_baseMergeDeep.js"() {
      init_assignMergeValue();
      init_cloneBuffer();
      init_cloneTypedArray();
      init_copyArray();
      init_initCloneObject();
      init_isArguments();
      init_isArray();
      init_isArrayLikeObject();
      init_isBuffer();
      init_isFunction();
      init_isObject();
      init_isPlainObject();
      init_isTypedArray();
      init_safeGet();
      init_toPlainObject();
      baseMergeDeep_default = baseMergeDeep;
    }
  });

  // node_modules/lodash-es/_baseMerge.js
  function baseMerge(object, source, srcIndex, customizer, stack) {
    if (object === source) {
      return;
    }
    baseFor_default(source, function(srcValue, key) {
      stack || (stack = new Stack_default());
      if (isObject_default(srcValue)) {
        baseMergeDeep_default(object, source, key, srcIndex, baseMerge, customizer, stack);
      } else {
        var newValue = customizer ? customizer(safeGet_default(object, key), srcValue, key + "", object, source, stack) : void 0;
        if (newValue === void 0) {
          newValue = srcValue;
        }
        assignMergeValue_default(object, key, newValue);
      }
    }, keysIn_default);
  }
  var baseMerge_default;
  var init_baseMerge = __esm({
    "node_modules/lodash-es/_baseMerge.js"() {
      init_Stack();
      init_assignMergeValue();
      init_baseFor();
      init_baseMergeDeep();
      init_isObject();
      init_keysIn();
      init_safeGet();
      baseMerge_default = baseMerge;
    }
  });

  // node_modules/lodash-es/isEqual.js
  function isEqual(value, other) {
    return baseIsEqual_default(value, other);
  }
  var isEqual_default;
  var init_isEqual = __esm({
    "node_modules/lodash-es/isEqual.js"() {
      init_baseIsEqual();
      isEqual_default = isEqual;
    }
  });

  // node_modules/lodash-es/merge.js
  var merge2, merge_default;
  var init_merge = __esm({
    "node_modules/lodash-es/merge.js"() {
      init_baseMerge();
      init_createAssigner();
      merge2 = createAssigner_default(function(object, source, srcIndex) {
        baseMerge_default(object, source, srcIndex);
      });
      merge_default = merge2;
    }
  });

  // node_modules/lodash-es/lodash.js
  var init_lodash = __esm({
    "node_modules/lodash-es/lodash.js"() {
      init_cloneDeep();
      init_isEqual();
      init_merge();
    }
  });

  // node_modules/parchment/dist/parchment.js
  var parchment_exports = {};
  __export(parchment_exports, {
    Attributor: () => Attributor,
    AttributorStore: () => AttributorStore$1,
    BlockBlot: () => BlockBlot$1,
    ClassAttributor: () => ClassAttributor$1,
    ContainerBlot: () => ContainerBlot$1,
    EmbedBlot: () => EmbedBlot$1,
    InlineBlot: () => InlineBlot$1,
    LeafBlot: () => LeafBlot$1,
    ParentBlot: () => ParentBlot$1,
    Registry: () => Registry,
    Scope: () => Scope,
    ScrollBlot: () => ScrollBlot$1,
    StyleAttributor: () => StyleAttributor$1,
    TextBlot: () => TextBlot$1
  });
  function match(node, prefix2) {
    return (node.getAttribute("class") || "").split(/\s+/).filter((name) => name.indexOf(`${prefix2}-`) === 0);
  }
  function camelize2(name) {
    const parts = name.split("-"), rest = parts.slice(1).map((part) => part[0].toUpperCase() + part.slice(1)).join("");
    return parts[0] + rest;
  }
  function makeAttachedBlot(node, scroll) {
    const found = scroll.find(node);
    if (found)
      return found;
    try {
      return scroll.create(node);
    } catch {
      const blot = scroll.create(Scope.INLINE);
      return Array.from(node.childNodes).forEach((child) => {
        blot.domNode.appendChild(child);
      }), node.parentNode && node.parentNode.replaceChild(blot.domNode, node), blot.attach(), blot;
    }
  }
  function isEqual2(obj1, obj2) {
    if (Object.keys(obj1).length !== Object.keys(obj2).length)
      return false;
    for (const prop in obj1)
      if (obj1[prop] !== obj2[prop])
        return false;
    return true;
  }
  var Scope, Attributor, ParchmentError, _Registry, Registry, ClassAttributor, ClassAttributor$1, StyleAttributor, StyleAttributor$1, AttributorStore, AttributorStore$1, _ShadowBlot, ShadowBlot, _LeafBlot, LeafBlot, LeafBlot$1, LinkedList, _ParentBlot, ParentBlot, ParentBlot$1, _InlineBlot, InlineBlot, InlineBlot$1, _BlockBlot, BlockBlot, BlockBlot$1, _ContainerBlot, ContainerBlot, ContainerBlot$1, EmbedBlot, EmbedBlot$1, OBSERVER_CONFIG, MAX_OPTIMIZE_ITERATIONS, _ScrollBlot, ScrollBlot, ScrollBlot$1, _TextBlot, TextBlot, TextBlot$1;
  var init_parchment = __esm({
    "node_modules/parchment/dist/parchment.js"() {
      Scope = /* @__PURE__ */ ((Scope2) => (Scope2[Scope2.TYPE = 3] = "TYPE", Scope2[Scope2.LEVEL = 12] = "LEVEL", Scope2[Scope2.ATTRIBUTE = 13] = "ATTRIBUTE", Scope2[Scope2.BLOT = 14] = "BLOT", Scope2[Scope2.INLINE = 7] = "INLINE", Scope2[Scope2.BLOCK = 11] = "BLOCK", Scope2[Scope2.BLOCK_BLOT = 10] = "BLOCK_BLOT", Scope2[Scope2.INLINE_BLOT = 6] = "INLINE_BLOT", Scope2[Scope2.BLOCK_ATTRIBUTE = 9] = "BLOCK_ATTRIBUTE", Scope2[Scope2.INLINE_ATTRIBUTE = 5] = "INLINE_ATTRIBUTE", Scope2[Scope2.ANY = 15] = "ANY", Scope2))(Scope || {});
      Attributor = class {
        constructor(attrName, keyName, options = {}) {
          this.attrName = attrName, this.keyName = keyName;
          const attributeBit = Scope.TYPE & Scope.ATTRIBUTE;
          this.scope = options.scope != null ? (
            // Ignore type bits, force attribute bit
            options.scope & Scope.LEVEL | attributeBit
          ) : Scope.ATTRIBUTE, options.whitelist != null && (this.whitelist = options.whitelist);
        }
        static keys(node) {
          return Array.from(node.attributes).map((item) => item.name);
        }
        add(node, value) {
          return this.canAdd(node, value) ? (node.setAttribute(this.keyName, value), true) : false;
        }
        canAdd(_node, value) {
          return this.whitelist == null ? true : typeof value == "string" ? this.whitelist.indexOf(value.replace(/["']/g, "")) > -1 : this.whitelist.indexOf(value) > -1;
        }
        remove(node) {
          node.removeAttribute(this.keyName);
        }
        value(node) {
          const value = node.getAttribute(this.keyName);
          return this.canAdd(node, value) && value ? value : "";
        }
      };
      ParchmentError = class extends Error {
        constructor(message) {
          message = "[Parchment] " + message, super(message), this.message = message, this.name = this.constructor.name;
        }
      };
      _Registry = class _Registry2 {
        constructor() {
          this.attributes = {}, this.classes = {}, this.tags = {}, this.types = {};
        }
        static find(node, bubble = false) {
          if (node == null)
            return null;
          if (this.blots.has(node))
            return this.blots.get(node) || null;
          if (bubble) {
            let parentNode = null;
            try {
              parentNode = node.parentNode;
            } catch {
              return null;
            }
            return this.find(parentNode, bubble);
          }
          return null;
        }
        create(scroll, input, value) {
          const match2 = this.query(input);
          if (match2 == null)
            throw new ParchmentError(`Unable to create ${input} blot`);
          const blotClass = match2, node = (
            // @ts-expect-error Fix me later
            input instanceof Node || input.nodeType === Node.TEXT_NODE ? input : blotClass.create(value)
          ), blot = new blotClass(scroll, node, value);
          return _Registry2.blots.set(blot.domNode, blot), blot;
        }
        find(node, bubble = false) {
          return _Registry2.find(node, bubble);
        }
        query(query, scope2 = Scope.ANY) {
          let match2;
          return typeof query == "string" ? match2 = this.types[query] || this.attributes[query] : query instanceof Text || query.nodeType === Node.TEXT_NODE ? match2 = this.types.text : typeof query == "number" ? query & Scope.LEVEL & Scope.BLOCK ? match2 = this.types.block : query & Scope.LEVEL & Scope.INLINE && (match2 = this.types.inline) : query instanceof Element && ((query.getAttribute("class") || "").split(/\s+/).some((name) => (match2 = this.classes[name], !!match2)), match2 = match2 || this.tags[query.tagName]), match2 == null ? null : "scope" in match2 && scope2 & Scope.LEVEL & match2.scope && scope2 & Scope.TYPE & match2.scope ? match2 : null;
        }
        register(...definitions) {
          return definitions.map((definition) => {
            const isBlot = "blotName" in definition, isAttr = "attrName" in definition;
            if (!isBlot && !isAttr)
              throw new ParchmentError("Invalid definition");
            if (isBlot && definition.blotName === "abstract")
              throw new ParchmentError("Cannot register abstract class");
            const key = isBlot ? definition.blotName : isAttr ? definition.attrName : void 0;
            return this.types[key] = definition, isAttr ? typeof definition.keyName == "string" && (this.attributes[definition.keyName] = definition) : isBlot && (definition.className && (this.classes[definition.className] = definition), definition.tagName && (Array.isArray(definition.tagName) ? definition.tagName = definition.tagName.map((tagName) => tagName.toUpperCase()) : definition.tagName = definition.tagName.toUpperCase(), (Array.isArray(definition.tagName) ? definition.tagName : [definition.tagName]).forEach((tag) => {
              (this.tags[tag] == null || definition.className == null) && (this.tags[tag] = definition);
            }))), definition;
          });
        }
      };
      _Registry.blots = /* @__PURE__ */ new WeakMap();
      Registry = _Registry;
      ClassAttributor = class extends Attributor {
        static keys(node) {
          return (node.getAttribute("class") || "").split(/\s+/).map((name) => name.split("-").slice(0, -1).join("-"));
        }
        add(node, value) {
          return this.canAdd(node, value) ? (this.remove(node), node.classList.add(`${this.keyName}-${value}`), true) : false;
        }
        remove(node) {
          match(node, this.keyName).forEach((name) => {
            node.classList.remove(name);
          }), node.classList.length === 0 && node.removeAttribute("class");
        }
        value(node) {
          const value = (match(node, this.keyName)[0] || "").slice(this.keyName.length + 1);
          return this.canAdd(node, value) ? value : "";
        }
      };
      ClassAttributor$1 = ClassAttributor;
      StyleAttributor = class extends Attributor {
        static keys(node) {
          return (node.getAttribute("style") || "").split(";").map((value) => value.split(":")[0].trim());
        }
        add(node, value) {
          return this.canAdd(node, value) ? (node.style[camelize2(this.keyName)] = value, true) : false;
        }
        remove(node) {
          node.style[camelize2(this.keyName)] = "", node.getAttribute("style") || node.removeAttribute("style");
        }
        value(node) {
          const value = node.style[camelize2(this.keyName)];
          return this.canAdd(node, value) ? value : "";
        }
      };
      StyleAttributor$1 = StyleAttributor;
      AttributorStore = class {
        constructor(domNode) {
          this.attributes = {}, this.domNode = domNode, this.build();
        }
        attribute(attribute, value) {
          value ? attribute.add(this.domNode, value) && (attribute.value(this.domNode) != null ? this.attributes[attribute.attrName] = attribute : delete this.attributes[attribute.attrName]) : (attribute.remove(this.domNode), delete this.attributes[attribute.attrName]);
        }
        build() {
          this.attributes = {};
          const blot = Registry.find(this.domNode);
          if (blot == null)
            return;
          const attributes = Attributor.keys(this.domNode), classes = ClassAttributor$1.keys(this.domNode), styles = StyleAttributor$1.keys(this.domNode);
          attributes.concat(classes).concat(styles).forEach((name) => {
            const attr = blot.scroll.query(name, Scope.ATTRIBUTE);
            attr instanceof Attributor && (this.attributes[attr.attrName] = attr);
          });
        }
        copy(target) {
          Object.keys(this.attributes).forEach((key) => {
            const value = this.attributes[key].value(this.domNode);
            target.format(key, value);
          });
        }
        move(target) {
          this.copy(target), Object.keys(this.attributes).forEach((key) => {
            this.attributes[key].remove(this.domNode);
          }), this.attributes = {};
        }
        values() {
          return Object.keys(this.attributes).reduce(
            (attributes, name) => (attributes[name] = this.attributes[name].value(this.domNode), attributes),
            {}
          );
        }
      };
      AttributorStore$1 = AttributorStore;
      _ShadowBlot = class _ShadowBlot2 {
        constructor(scroll, domNode) {
          this.scroll = scroll, this.domNode = domNode, Registry.blots.set(domNode, this), this.prev = null, this.next = null;
        }
        static create(rawValue) {
          if (this.tagName == null)
            throw new ParchmentError("Blot definition missing tagName");
          let node, value;
          return Array.isArray(this.tagName) ? (typeof rawValue == "string" ? (value = rawValue.toUpperCase(), parseInt(value, 10).toString() === value && (value = parseInt(value, 10))) : typeof rawValue == "number" && (value = rawValue), typeof value == "number" ? node = document.createElement(this.tagName[value - 1]) : value && this.tagName.indexOf(value) > -1 ? node = document.createElement(value) : node = document.createElement(this.tagName[0])) : node = document.createElement(this.tagName), this.className && node.classList.add(this.className), node;
        }
        // Hack for accessing inherited static methods
        get statics() {
          return this.constructor;
        }
        attach() {
        }
        clone() {
          const domNode = this.domNode.cloneNode(false);
          return this.scroll.create(domNode);
        }
        detach() {
          this.parent != null && this.parent.removeChild(this), Registry.blots.delete(this.domNode);
        }
        deleteAt(index, length) {
          this.isolate(index, length).remove();
        }
        formatAt(index, length, name, value) {
          const blot = this.isolate(index, length);
          if (this.scroll.query(name, Scope.BLOT) != null && value)
            blot.wrap(name, value);
          else if (this.scroll.query(name, Scope.ATTRIBUTE) != null) {
            const parent = this.scroll.create(this.statics.scope);
            blot.wrap(parent), parent.format(name, value);
          }
        }
        insertAt(index, value, def) {
          const blot = def == null ? this.scroll.create("text", value) : this.scroll.create(value, def), ref = this.split(index);
          this.parent.insertBefore(blot, ref || void 0);
        }
        isolate(index, length) {
          const target = this.split(index);
          if (target == null)
            throw new Error("Attempt to isolate at end");
          return target.split(length), target;
        }
        length() {
          return 1;
        }
        offset(root2 = this.parent) {
          return this.parent == null || this === root2 ? 0 : this.parent.children.offset(this) + this.parent.offset(root2);
        }
        optimize(_context) {
          this.statics.requiredContainer && !(this.parent instanceof this.statics.requiredContainer) && this.wrap(this.statics.requiredContainer.blotName);
        }
        remove() {
          this.domNode.parentNode != null && this.domNode.parentNode.removeChild(this.domNode), this.detach();
        }
        replaceWith(name, value) {
          const replacement = typeof name == "string" ? this.scroll.create(name, value) : name;
          return this.parent != null && (this.parent.insertBefore(replacement, this.next || void 0), this.remove()), replacement;
        }
        split(index, _force) {
          return index === 0 ? this : this.next;
        }
        update(_mutations, _context) {
        }
        wrap(name, value) {
          const wrapper = typeof name == "string" ? this.scroll.create(name, value) : name;
          if (this.parent != null && this.parent.insertBefore(wrapper, this.next || void 0), typeof wrapper.appendChild != "function")
            throw new ParchmentError(`Cannot wrap ${name}`);
          return wrapper.appendChild(this), wrapper;
        }
      };
      _ShadowBlot.blotName = "abstract";
      ShadowBlot = _ShadowBlot;
      _LeafBlot = class _LeafBlot2 extends ShadowBlot {
        /**
         * Returns the value represented by domNode if it is this Blot's type
         * No checking that domNode can represent this Blot type is required so
         * applications needing it should check externally before calling.
         */
        static value(_domNode) {
          return true;
        }
        /**
         * Given location represented by node and offset from DOM Selection Range,
         * return index to that location.
         */
        index(node, offset) {
          return this.domNode === node || this.domNode.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_CONTAINED_BY ? Math.min(offset, 1) : -1;
        }
        /**
         * Given index to location within blot, return node and offset representing
         * that location, consumable by DOM Selection Range
         */
        position(index, _inclusive) {
          let offset = Array.from(this.parent.domNode.childNodes).indexOf(this.domNode);
          return index > 0 && (offset += 1), [this.parent.domNode, offset];
        }
        /**
         * Return value represented by this blot
         * Should not change without interaction from API or
         * user change detectable by update()
         */
        value() {
          return {
            [this.statics.blotName]: this.statics.value(this.domNode) || true
          };
        }
      };
      _LeafBlot.scope = Scope.INLINE_BLOT;
      LeafBlot = _LeafBlot;
      LeafBlot$1 = LeafBlot;
      LinkedList = class {
        constructor() {
          this.head = null, this.tail = null, this.length = 0;
        }
        append(...nodes) {
          if (this.insertBefore(nodes[0], null), nodes.length > 1) {
            const rest = nodes.slice(1);
            this.append(...rest);
          }
        }
        at(index) {
          const next = this.iterator();
          let cur = next();
          for (; cur && index > 0; )
            index -= 1, cur = next();
          return cur;
        }
        contains(node) {
          const next = this.iterator();
          let cur = next();
          for (; cur; ) {
            if (cur === node)
              return true;
            cur = next();
          }
          return false;
        }
        indexOf(node) {
          const next = this.iterator();
          let cur = next(), index = 0;
          for (; cur; ) {
            if (cur === node)
              return index;
            index += 1, cur = next();
          }
          return -1;
        }
        insertBefore(node, refNode) {
          node != null && (this.remove(node), node.next = refNode, refNode != null ? (node.prev = refNode.prev, refNode.prev != null && (refNode.prev.next = node), refNode.prev = node, refNode === this.head && (this.head = node)) : this.tail != null ? (this.tail.next = node, node.prev = this.tail, this.tail = node) : (node.prev = null, this.head = this.tail = node), this.length += 1);
        }
        offset(target) {
          let index = 0, cur = this.head;
          for (; cur != null; ) {
            if (cur === target)
              return index;
            index += cur.length(), cur = cur.next;
          }
          return -1;
        }
        remove(node) {
          this.contains(node) && (node.prev != null && (node.prev.next = node.next), node.next != null && (node.next.prev = node.prev), node === this.head && (this.head = node.next), node === this.tail && (this.tail = node.prev), this.length -= 1);
        }
        iterator(curNode = this.head) {
          return () => {
            const ret = curNode;
            return curNode != null && (curNode = curNode.next), ret;
          };
        }
        find(index, inclusive = false) {
          const next = this.iterator();
          let cur = next();
          for (; cur; ) {
            const length = cur.length();
            if (index < length || inclusive && index === length && (cur.next == null || cur.next.length() !== 0))
              return [cur, index];
            index -= length, cur = next();
          }
          return [null, 0];
        }
        forEach(callback) {
          const next = this.iterator();
          let cur = next();
          for (; cur; )
            callback(cur), cur = next();
        }
        forEachAt(index, length, callback) {
          if (length <= 0)
            return;
          const [startNode, offset] = this.find(index);
          let curIndex = index - offset;
          const next = this.iterator(startNode);
          let cur = next();
          for (; cur && curIndex < index + length; ) {
            const curLength = cur.length();
            index > curIndex ? callback(
              cur,
              index - curIndex,
              Math.min(length, curIndex + curLength - index)
            ) : callback(cur, 0, Math.min(curLength, index + length - curIndex)), curIndex += curLength, cur = next();
          }
        }
        map(callback) {
          return this.reduce((memo, cur) => (memo.push(callback(cur)), memo), []);
        }
        reduce(callback, memo) {
          const next = this.iterator();
          let cur = next();
          for (; cur; )
            memo = callback(memo, cur), cur = next();
          return memo;
        }
      };
      _ParentBlot = class _ParentBlot2 extends ShadowBlot {
        constructor(scroll, domNode) {
          super(scroll, domNode), this.uiNode = null, this.build();
        }
        appendChild(other) {
          this.insertBefore(other);
        }
        attach() {
          super.attach(), this.children.forEach((child) => {
            child.attach();
          });
        }
        attachUI(node) {
          this.uiNode != null && this.uiNode.remove(), this.uiNode = node, _ParentBlot2.uiClass && this.uiNode.classList.add(_ParentBlot2.uiClass), this.uiNode.setAttribute("contenteditable", "false"), this.domNode.insertBefore(this.uiNode, this.domNode.firstChild);
        }
        /**
         * Called during construction, should fill its own children LinkedList.
         */
        build() {
          this.children = new LinkedList(), Array.from(this.domNode.childNodes).filter((node) => node !== this.uiNode).reverse().forEach((node) => {
            try {
              const child = makeAttachedBlot(node, this.scroll);
              this.insertBefore(child, this.children.head || void 0);
            } catch (err) {
              if (err instanceof ParchmentError)
                return;
              throw err;
            }
          });
        }
        deleteAt(index, length) {
          if (index === 0 && length === this.length())
            return this.remove();
          this.children.forEachAt(index, length, (child, offset, childLength) => {
            child.deleteAt(offset, childLength);
          });
        }
        descendant(criteria, index = 0) {
          const [child, offset] = this.children.find(index);
          return criteria.blotName == null && criteria(child) || criteria.blotName != null && child instanceof criteria ? [child, offset] : child instanceof _ParentBlot2 ? child.descendant(criteria, offset) : [null, -1];
        }
        descendants(criteria, index = 0, length = Number.MAX_VALUE) {
          let descendants = [], lengthLeft = length;
          return this.children.forEachAt(
            index,
            length,
            (child, childIndex, childLength) => {
              (criteria.blotName == null && criteria(child) || criteria.blotName != null && child instanceof criteria) && descendants.push(child), child instanceof _ParentBlot2 && (descendants = descendants.concat(
                child.descendants(criteria, childIndex, lengthLeft)
              )), lengthLeft -= childLength;
            }
          ), descendants;
        }
        detach() {
          this.children.forEach((child) => {
            child.detach();
          }), super.detach();
        }
        enforceAllowedChildren() {
          let done = false;
          this.children.forEach((child) => {
            done || this.statics.allowedChildren.some(
              (def) => child instanceof def
            ) || (child.statics.scope === Scope.BLOCK_BLOT ? (child.next != null && this.splitAfter(child), child.prev != null && this.splitAfter(child.prev), child.parent.unwrap(), done = true) : child instanceof _ParentBlot2 ? child.unwrap() : child.remove());
          });
        }
        formatAt(index, length, name, value) {
          this.children.forEachAt(index, length, (child, offset, childLength) => {
            child.formatAt(offset, childLength, name, value);
          });
        }
        insertAt(index, value, def) {
          const [child, offset] = this.children.find(index);
          if (child)
            child.insertAt(offset, value, def);
          else {
            const blot = def == null ? this.scroll.create("text", value) : this.scroll.create(value, def);
            this.appendChild(blot);
          }
        }
        insertBefore(childBlot, refBlot) {
          childBlot.parent != null && childBlot.parent.children.remove(childBlot);
          let refDomNode = null;
          this.children.insertBefore(childBlot, refBlot || null), childBlot.parent = this, refBlot != null && (refDomNode = refBlot.domNode), (this.domNode.parentNode !== childBlot.domNode || this.domNode.nextSibling !== refDomNode) && this.domNode.insertBefore(childBlot.domNode, refDomNode), childBlot.attach();
        }
        length() {
          return this.children.reduce((memo, child) => memo + child.length(), 0);
        }
        moveChildren(targetParent, refNode) {
          this.children.forEach((child) => {
            targetParent.insertBefore(child, refNode);
          });
        }
        optimize(context) {
          if (super.optimize(context), this.enforceAllowedChildren(), this.uiNode != null && this.uiNode !== this.domNode.firstChild && this.domNode.insertBefore(this.uiNode, this.domNode.firstChild), this.children.length === 0)
            if (this.statics.defaultChild != null) {
              const child = this.scroll.create(this.statics.defaultChild.blotName);
              this.appendChild(child);
            } else
              this.remove();
        }
        path(index, inclusive = false) {
          const [child, offset] = this.children.find(index, inclusive), position = [[this, index]];
          return child instanceof _ParentBlot2 ? position.concat(child.path(offset, inclusive)) : (child != null && position.push([child, offset]), position);
        }
        removeChild(child) {
          this.children.remove(child);
        }
        replaceWith(name, value) {
          const replacement = typeof name == "string" ? this.scroll.create(name, value) : name;
          return replacement instanceof _ParentBlot2 && this.moveChildren(replacement), super.replaceWith(replacement);
        }
        split(index, force = false) {
          if (!force) {
            if (index === 0)
              return this;
            if (index === this.length())
              return this.next;
          }
          const after = this.clone();
          return this.parent && this.parent.insertBefore(after, this.next || void 0), this.children.forEachAt(index, this.length(), (child, offset, _length) => {
            const split = child.split(offset, force);
            split != null && after.appendChild(split);
          }), after;
        }
        splitAfter(child) {
          const after = this.clone();
          for (; child.next != null; )
            after.appendChild(child.next);
          return this.parent && this.parent.insertBefore(after, this.next || void 0), after;
        }
        unwrap() {
          this.parent && this.moveChildren(this.parent, this.next || void 0), this.remove();
        }
        update(mutations, _context) {
          const addedNodes = [], removedNodes = [];
          mutations.forEach((mutation) => {
            mutation.target === this.domNode && mutation.type === "childList" && (addedNodes.push(...mutation.addedNodes), removedNodes.push(...mutation.removedNodes));
          }), removedNodes.forEach((node) => {
            if (node.parentNode != null && // @ts-expect-error Fix me later
            node.tagName !== "IFRAME" && document.body.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_CONTAINED_BY)
              return;
            const blot = this.scroll.find(node);
            blot != null && (blot.domNode.parentNode == null || blot.domNode.parentNode === this.domNode) && blot.detach();
          }), addedNodes.filter((node) => node.parentNode === this.domNode && node !== this.uiNode).sort((a, b) => a === b ? 0 : a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? 1 : -1).forEach((node) => {
            let refBlot = null;
            node.nextSibling != null && (refBlot = this.scroll.find(node.nextSibling));
            const blot = makeAttachedBlot(node, this.scroll);
            (blot.next !== refBlot || blot.next == null) && (blot.parent != null && blot.parent.removeChild(this), this.insertBefore(blot, refBlot || void 0));
          }), this.enforceAllowedChildren();
        }
      };
      _ParentBlot.uiClass = "";
      ParentBlot = _ParentBlot;
      ParentBlot$1 = ParentBlot;
      _InlineBlot = class _InlineBlot2 extends ParentBlot$1 {
        static create(value) {
          return super.create(value);
        }
        static formats(domNode, scroll) {
          const match2 = scroll.query(_InlineBlot2.blotName);
          if (!(match2 != null && domNode.tagName === match2.tagName)) {
            if (typeof this.tagName == "string")
              return true;
            if (Array.isArray(this.tagName))
              return domNode.tagName.toLowerCase();
          }
        }
        constructor(scroll, domNode) {
          super(scroll, domNode), this.attributes = new AttributorStore$1(this.domNode);
        }
        format(name, value) {
          if (name === this.statics.blotName && !value)
            this.children.forEach((child) => {
              child instanceof _InlineBlot2 || (child = child.wrap(_InlineBlot2.blotName, true)), this.attributes.copy(child);
            }), this.unwrap();
          else {
            const format = this.scroll.query(name, Scope.INLINE);
            if (format == null)
              return;
            format instanceof Attributor ? this.attributes.attribute(format, value) : value && (name !== this.statics.blotName || this.formats()[name] !== value) && this.replaceWith(name, value);
          }
        }
        formats() {
          const formats = this.attributes.values(), format = this.statics.formats(this.domNode, this.scroll);
          return format != null && (formats[this.statics.blotName] = format), formats;
        }
        formatAt(index, length, name, value) {
          this.formats()[name] != null || this.scroll.query(name, Scope.ATTRIBUTE) ? this.isolate(index, length).format(name, value) : super.formatAt(index, length, name, value);
        }
        optimize(context) {
          super.optimize(context);
          const formats = this.formats();
          if (Object.keys(formats).length === 0)
            return this.unwrap();
          const next = this.next;
          next instanceof _InlineBlot2 && next.prev === this && isEqual2(formats, next.formats()) && (next.moveChildren(this), next.remove());
        }
        replaceWith(name, value) {
          const replacement = super.replaceWith(name, value);
          return this.attributes.copy(replacement), replacement;
        }
        update(mutations, context) {
          super.update(mutations, context), mutations.some(
            (mutation) => mutation.target === this.domNode && mutation.type === "attributes"
          ) && this.attributes.build();
        }
        wrap(name, value) {
          const wrapper = super.wrap(name, value);
          return wrapper instanceof _InlineBlot2 && this.attributes.move(wrapper), wrapper;
        }
      };
      _InlineBlot.allowedChildren = [_InlineBlot, LeafBlot$1], _InlineBlot.blotName = "inline", _InlineBlot.scope = Scope.INLINE_BLOT, _InlineBlot.tagName = "SPAN";
      InlineBlot = _InlineBlot;
      InlineBlot$1 = InlineBlot;
      _BlockBlot = class _BlockBlot2 extends ParentBlot$1 {
        static create(value) {
          return super.create(value);
        }
        static formats(domNode, scroll) {
          const match2 = scroll.query(_BlockBlot2.blotName);
          if (!(match2 != null && domNode.tagName === match2.tagName)) {
            if (typeof this.tagName == "string")
              return true;
            if (Array.isArray(this.tagName))
              return domNode.tagName.toLowerCase();
          }
        }
        constructor(scroll, domNode) {
          super(scroll, domNode), this.attributes = new AttributorStore$1(this.domNode);
        }
        format(name, value) {
          const format = this.scroll.query(name, Scope.BLOCK);
          format != null && (format instanceof Attributor ? this.attributes.attribute(format, value) : name === this.statics.blotName && !value ? this.replaceWith(_BlockBlot2.blotName) : value && (name !== this.statics.blotName || this.formats()[name] !== value) && this.replaceWith(name, value));
        }
        formats() {
          const formats = this.attributes.values(), format = this.statics.formats(this.domNode, this.scroll);
          return format != null && (formats[this.statics.blotName] = format), formats;
        }
        formatAt(index, length, name, value) {
          this.scroll.query(name, Scope.BLOCK) != null ? this.format(name, value) : super.formatAt(index, length, name, value);
        }
        insertAt(index, value, def) {
          if (def == null || this.scroll.query(value, Scope.INLINE) != null)
            super.insertAt(index, value, def);
          else {
            const after = this.split(index);
            if (after != null) {
              const blot = this.scroll.create(value, def);
              after.parent.insertBefore(blot, after);
            } else
              throw new Error("Attempt to insertAt after block boundaries");
          }
        }
        replaceWith(name, value) {
          const replacement = super.replaceWith(name, value);
          return this.attributes.copy(replacement), replacement;
        }
        update(mutations, context) {
          super.update(mutations, context), mutations.some(
            (mutation) => mutation.target === this.domNode && mutation.type === "attributes"
          ) && this.attributes.build();
        }
      };
      _BlockBlot.blotName = "block", _BlockBlot.scope = Scope.BLOCK_BLOT, _BlockBlot.tagName = "P", _BlockBlot.allowedChildren = [
        InlineBlot$1,
        _BlockBlot,
        LeafBlot$1
      ];
      BlockBlot = _BlockBlot;
      BlockBlot$1 = BlockBlot;
      _ContainerBlot = class _ContainerBlot2 extends ParentBlot$1 {
        checkMerge() {
          return this.next !== null && this.next.statics.blotName === this.statics.blotName;
        }
        deleteAt(index, length) {
          super.deleteAt(index, length), this.enforceAllowedChildren();
        }
        formatAt(index, length, name, value) {
          super.formatAt(index, length, name, value), this.enforceAllowedChildren();
        }
        insertAt(index, value, def) {
          super.insertAt(index, value, def), this.enforceAllowedChildren();
        }
        optimize(context) {
          super.optimize(context), this.children.length > 0 && this.next != null && this.checkMerge() && (this.next.moveChildren(this), this.next.remove());
        }
      };
      _ContainerBlot.blotName = "container", _ContainerBlot.scope = Scope.BLOCK_BLOT;
      ContainerBlot = _ContainerBlot;
      ContainerBlot$1 = ContainerBlot;
      EmbedBlot = class extends LeafBlot$1 {
        static formats(_domNode, _scroll) {
        }
        format(name, value) {
          super.formatAt(0, this.length(), name, value);
        }
        formatAt(index, length, name, value) {
          index === 0 && length === this.length() ? this.format(name, value) : super.formatAt(index, length, name, value);
        }
        formats() {
          return this.statics.formats(this.domNode, this.scroll);
        }
      };
      EmbedBlot$1 = EmbedBlot;
      OBSERVER_CONFIG = {
        attributes: true,
        characterData: true,
        characterDataOldValue: true,
        childList: true,
        subtree: true
      };
      MAX_OPTIMIZE_ITERATIONS = 100;
      _ScrollBlot = class _ScrollBlot2 extends ParentBlot$1 {
        constructor(registry, node) {
          super(null, node), this.registry = registry, this.scroll = this, this.build(), this.observer = new MutationObserver((mutations) => {
            this.update(mutations);
          }), this.observer.observe(this.domNode, OBSERVER_CONFIG), this.attach();
        }
        create(input, value) {
          return this.registry.create(this, input, value);
        }
        find(node, bubble = false) {
          const blot = this.registry.find(node, bubble);
          return blot ? blot.scroll === this ? blot : bubble ? this.find(blot.scroll.domNode.parentNode, true) : null : null;
        }
        query(query, scope2 = Scope.ANY) {
          return this.registry.query(query, scope2);
        }
        register(...definitions) {
          return this.registry.register(...definitions);
        }
        build() {
          this.scroll != null && super.build();
        }
        detach() {
          super.detach(), this.observer.disconnect();
        }
        deleteAt(index, length) {
          this.update(), index === 0 && length === this.length() ? this.children.forEach((child) => {
            child.remove();
          }) : super.deleteAt(index, length);
        }
        formatAt(index, length, name, value) {
          this.update(), super.formatAt(index, length, name, value);
        }
        insertAt(index, value, def) {
          this.update(), super.insertAt(index, value, def);
        }
        optimize(mutations = [], context = {}) {
          super.optimize(context);
          const mutationsMap = context.mutationsMap || /* @__PURE__ */ new WeakMap();
          let records = Array.from(this.observer.takeRecords());
          for (; records.length > 0; )
            mutations.push(records.pop());
          const mark = (blot, markParent = true) => {
            blot == null || blot === this || blot.domNode.parentNode != null && (mutationsMap.has(blot.domNode) || mutationsMap.set(blot.domNode, []), markParent && mark(blot.parent));
          }, optimize = (blot) => {
            mutationsMap.has(blot.domNode) && (blot instanceof ParentBlot$1 && blot.children.forEach(optimize), mutationsMap.delete(blot.domNode), blot.optimize(context));
          };
          let remaining = mutations;
          for (let i = 0; remaining.length > 0; i += 1) {
            if (i >= MAX_OPTIMIZE_ITERATIONS)
              throw new Error("[Parchment] Maximum optimize iterations reached");
            for (remaining.forEach((mutation) => {
              const blot = this.find(mutation.target, true);
              blot != null && (blot.domNode === mutation.target && (mutation.type === "childList" ? (mark(this.find(mutation.previousSibling, false)), Array.from(mutation.addedNodes).forEach((node) => {
                const child = this.find(node, false);
                mark(child, false), child instanceof ParentBlot$1 && child.children.forEach((grandChild) => {
                  mark(grandChild, false);
                });
              })) : mutation.type === "attributes" && mark(blot.prev)), mark(blot));
            }), this.children.forEach(optimize), remaining = Array.from(this.observer.takeRecords()), records = remaining.slice(); records.length > 0; )
              mutations.push(records.pop());
          }
        }
        update(mutations, context = {}) {
          mutations = mutations || this.observer.takeRecords();
          const mutationsMap = /* @__PURE__ */ new WeakMap();
          mutations.map((mutation) => {
            const blot = this.find(mutation.target, true);
            return blot == null ? null : mutationsMap.has(blot.domNode) ? (mutationsMap.get(blot.domNode).push(mutation), null) : (mutationsMap.set(blot.domNode, [mutation]), blot);
          }).forEach((blot) => {
            blot != null && blot !== this && mutationsMap.has(blot.domNode) && blot.update(mutationsMap.get(blot.domNode) || [], context);
          }), context.mutationsMap = mutationsMap, mutationsMap.has(this.domNode) && super.update(mutationsMap.get(this.domNode), context), this.optimize(mutations, context);
        }
      };
      _ScrollBlot.blotName = "scroll", _ScrollBlot.defaultChild = BlockBlot$1, _ScrollBlot.allowedChildren = [BlockBlot$1, ContainerBlot$1], _ScrollBlot.scope = Scope.BLOCK_BLOT, _ScrollBlot.tagName = "DIV";
      ScrollBlot = _ScrollBlot;
      ScrollBlot$1 = ScrollBlot;
      _TextBlot = class _TextBlot2 extends LeafBlot$1 {
        static create(value) {
          return document.createTextNode(value);
        }
        static value(domNode) {
          return domNode.data;
        }
        constructor(scroll, node) {
          super(scroll, node), this.text = this.statics.value(this.domNode);
        }
        deleteAt(index, length) {
          this.domNode.data = this.text = this.text.slice(0, index) + this.text.slice(index + length);
        }
        index(node, offset) {
          return this.domNode === node ? offset : -1;
        }
        insertAt(index, value, def) {
          def == null ? (this.text = this.text.slice(0, index) + value + this.text.slice(index), this.domNode.data = this.text) : super.insertAt(index, value, def);
        }
        length() {
          return this.text.length;
        }
        optimize(context) {
          super.optimize(context), this.text = this.statics.value(this.domNode), this.text.length === 0 ? this.remove() : this.next instanceof _TextBlot2 && this.next.prev === this && (this.insertAt(this.length(), this.next.value()), this.next.remove());
        }
        position(index, _inclusive = false) {
          return [this.domNode, index];
        }
        split(index, force = false) {
          if (!force) {
            if (index === 0)
              return this;
            if (index === this.length())
              return this.next;
          }
          const after = this.scroll.create(this.domNode.splitText(index));
          return this.parent.insertBefore(after, this.next || void 0), this.text = this.statics.value(this.domNode), after;
        }
        update(mutations, _context) {
          mutations.some((mutation) => mutation.type === "characterData" && mutation.target === this.domNode) && (this.text = this.statics.value(this.domNode));
        }
        value() {
          return this.text;
        }
      };
      _TextBlot.blotName = "text", _TextBlot.scope = Scope.INLINE_BLOT;
      TextBlot = _TextBlot;
      TextBlot$1 = TextBlot;
    }
  });

  // node_modules/fast-diff/diff.js
  var require_diff = __commonJS({
    "node_modules/fast-diff/diff.js"(exports2, module2) {
      var DIFF_DELETE = -1;
      var DIFF_INSERT = 1;
      var DIFF_EQUAL = 0;
      function diff_main(text1, text2, cursor_pos, cleanup2, _fix_unicode) {
        if (text1 === text2) {
          if (text1) {
            return [[DIFF_EQUAL, text1]];
          }
          return [];
        }
        if (cursor_pos != null) {
          var editdiff = find_cursor_edit_diff(text1, text2, cursor_pos);
          if (editdiff) {
            return editdiff;
          }
        }
        var commonlength = diff_commonPrefix(text1, text2);
        var commonprefix = text1.substring(0, commonlength);
        text1 = text1.substring(commonlength);
        text2 = text2.substring(commonlength);
        commonlength = diff_commonSuffix(text1, text2);
        var commonsuffix = text1.substring(text1.length - commonlength);
        text1 = text1.substring(0, text1.length - commonlength);
        text2 = text2.substring(0, text2.length - commonlength);
        var diffs = diff_compute_(text1, text2);
        if (commonprefix) {
          diffs.unshift([DIFF_EQUAL, commonprefix]);
        }
        if (commonsuffix) {
          diffs.push([DIFF_EQUAL, commonsuffix]);
        }
        diff_cleanupMerge(diffs, _fix_unicode);
        if (cleanup2) {
          diff_cleanupSemantic(diffs);
        }
        return diffs;
      }
      function diff_compute_(text1, text2) {
        var diffs;
        if (!text1) {
          return [[DIFF_INSERT, text2]];
        }
        if (!text2) {
          return [[DIFF_DELETE, text1]];
        }
        var longtext = text1.length > text2.length ? text1 : text2;
        var shorttext = text1.length > text2.length ? text2 : text1;
        var i = longtext.indexOf(shorttext);
        if (i !== -1) {
          diffs = [
            [DIFF_INSERT, longtext.substring(0, i)],
            [DIFF_EQUAL, shorttext],
            [DIFF_INSERT, longtext.substring(i + shorttext.length)]
          ];
          if (text1.length > text2.length) {
            diffs[0][0] = diffs[2][0] = DIFF_DELETE;
          }
          return diffs;
        }
        if (shorttext.length === 1) {
          return [
            [DIFF_DELETE, text1],
            [DIFF_INSERT, text2]
          ];
        }
        var hm = diff_halfMatch_(text1, text2);
        if (hm) {
          var text1_a = hm[0];
          var text1_b = hm[1];
          var text2_a = hm[2];
          var text2_b = hm[3];
          var mid_common = hm[4];
          var diffs_a = diff_main(text1_a, text2_a);
          var diffs_b = diff_main(text1_b, text2_b);
          return diffs_a.concat([[DIFF_EQUAL, mid_common]], diffs_b);
        }
        return diff_bisect_(text1, text2);
      }
      function diff_bisect_(text1, text2) {
        var text1_length = text1.length;
        var text2_length = text2.length;
        var max_d = Math.ceil((text1_length + text2_length) / 2);
        var v_offset = max_d;
        var v_length = 2 * max_d;
        var v1 = new Array(v_length);
        var v2 = new Array(v_length);
        for (var x = 0; x < v_length; x++) {
          v1[x] = -1;
          v2[x] = -1;
        }
        v1[v_offset + 1] = 0;
        v2[v_offset + 1] = 0;
        var delta = text1_length - text2_length;
        var front = delta % 2 !== 0;
        var k1start = 0;
        var k1end = 0;
        var k2start = 0;
        var k2end = 0;
        for (var d = 0; d < max_d; d++) {
          for (var k1 = -d + k1start; k1 <= d - k1end; k1 += 2) {
            var k1_offset = v_offset + k1;
            var x1;
            if (k1 === -d || k1 !== d && v1[k1_offset - 1] < v1[k1_offset + 1]) {
              x1 = v1[k1_offset + 1];
            } else {
              x1 = v1[k1_offset - 1] + 1;
            }
            var y1 = x1 - k1;
            while (x1 < text1_length && y1 < text2_length && text1.charAt(x1) === text2.charAt(y1)) {
              x1++;
              y1++;
            }
            v1[k1_offset] = x1;
            if (x1 > text1_length) {
              k1end += 2;
            } else if (y1 > text2_length) {
              k1start += 2;
            } else if (front) {
              var k2_offset = v_offset + delta - k1;
              if (k2_offset >= 0 && k2_offset < v_length && v2[k2_offset] !== -1) {
                var x2 = text1_length - v2[k2_offset];
                if (x1 >= x2) {
                  return diff_bisectSplit_(text1, text2, x1, y1);
                }
              }
            }
          }
          for (var k2 = -d + k2start; k2 <= d - k2end; k2 += 2) {
            var k2_offset = v_offset + k2;
            var x2;
            if (k2 === -d || k2 !== d && v2[k2_offset - 1] < v2[k2_offset + 1]) {
              x2 = v2[k2_offset + 1];
            } else {
              x2 = v2[k2_offset - 1] + 1;
            }
            var y2 = x2 - k2;
            while (x2 < text1_length && y2 < text2_length && text1.charAt(text1_length - x2 - 1) === text2.charAt(text2_length - y2 - 1)) {
              x2++;
              y2++;
            }
            v2[k2_offset] = x2;
            if (x2 > text1_length) {
              k2end += 2;
            } else if (y2 > text2_length) {
              k2start += 2;
            } else if (!front) {
              var k1_offset = v_offset + delta - k2;
              if (k1_offset >= 0 && k1_offset < v_length && v1[k1_offset] !== -1) {
                var x1 = v1[k1_offset];
                var y1 = v_offset + x1 - k1_offset;
                x2 = text1_length - x2;
                if (x1 >= x2) {
                  return diff_bisectSplit_(text1, text2, x1, y1);
                }
              }
            }
          }
        }
        return [
          [DIFF_DELETE, text1],
          [DIFF_INSERT, text2]
        ];
      }
      function diff_bisectSplit_(text1, text2, x, y) {
        var text1a = text1.substring(0, x);
        var text2a = text2.substring(0, y);
        var text1b = text1.substring(x);
        var text2b = text2.substring(y);
        var diffs = diff_main(text1a, text2a);
        var diffsb = diff_main(text1b, text2b);
        return diffs.concat(diffsb);
      }
      function diff_commonPrefix(text1, text2) {
        if (!text1 || !text2 || text1.charAt(0) !== text2.charAt(0)) {
          return 0;
        }
        var pointermin = 0;
        var pointermax = Math.min(text1.length, text2.length);
        var pointermid = pointermax;
        var pointerstart = 0;
        while (pointermin < pointermid) {
          if (text1.substring(pointerstart, pointermid) == text2.substring(pointerstart, pointermid)) {
            pointermin = pointermid;
            pointerstart = pointermin;
          } else {
            pointermax = pointermid;
          }
          pointermid = Math.floor((pointermax - pointermin) / 2 + pointermin);
        }
        if (is_surrogate_pair_start(text1.charCodeAt(pointermid - 1))) {
          pointermid--;
        }
        return pointermid;
      }
      function diff_commonOverlap_(text1, text2) {
        var text1_length = text1.length;
        var text2_length = text2.length;
        if (text1_length == 0 || text2_length == 0) {
          return 0;
        }
        if (text1_length > text2_length) {
          text1 = text1.substring(text1_length - text2_length);
        } else if (text1_length < text2_length) {
          text2 = text2.substring(0, text1_length);
        }
        var text_length = Math.min(text1_length, text2_length);
        if (text1 == text2) {
          return text_length;
        }
        var best = 0;
        var length = 1;
        while (true) {
          var pattern = text1.substring(text_length - length);
          var found = text2.indexOf(pattern);
          if (found == -1) {
            return best;
          }
          length += found;
          if (found == 0 || text1.substring(text_length - length) == text2.substring(0, length)) {
            best = length;
            length++;
          }
        }
      }
      function diff_commonSuffix(text1, text2) {
        if (!text1 || !text2 || text1.slice(-1) !== text2.slice(-1)) {
          return 0;
        }
        var pointermin = 0;
        var pointermax = Math.min(text1.length, text2.length);
        var pointermid = pointermax;
        var pointerend = 0;
        while (pointermin < pointermid) {
          if (text1.substring(text1.length - pointermid, text1.length - pointerend) == text2.substring(text2.length - pointermid, text2.length - pointerend)) {
            pointermin = pointermid;
            pointerend = pointermin;
          } else {
            pointermax = pointermid;
          }
          pointermid = Math.floor((pointermax - pointermin) / 2 + pointermin);
        }
        if (is_surrogate_pair_end(text1.charCodeAt(text1.length - pointermid))) {
          pointermid--;
        }
        return pointermid;
      }
      function diff_halfMatch_(text1, text2) {
        var longtext = text1.length > text2.length ? text1 : text2;
        var shorttext = text1.length > text2.length ? text2 : text1;
        if (longtext.length < 4 || shorttext.length * 2 < longtext.length) {
          return null;
        }
        function diff_halfMatchI_(longtext2, shorttext2, i) {
          var seed = longtext2.substring(i, i + Math.floor(longtext2.length / 4));
          var j = -1;
          var best_common = "";
          var best_longtext_a, best_longtext_b, best_shorttext_a, best_shorttext_b;
          while ((j = shorttext2.indexOf(seed, j + 1)) !== -1) {
            var prefixLength = diff_commonPrefix(
              longtext2.substring(i),
              shorttext2.substring(j)
            );
            var suffixLength = diff_commonSuffix(
              longtext2.substring(0, i),
              shorttext2.substring(0, j)
            );
            if (best_common.length < suffixLength + prefixLength) {
              best_common = shorttext2.substring(j - suffixLength, j) + shorttext2.substring(j, j + prefixLength);
              best_longtext_a = longtext2.substring(0, i - suffixLength);
              best_longtext_b = longtext2.substring(i + prefixLength);
              best_shorttext_a = shorttext2.substring(0, j - suffixLength);
              best_shorttext_b = shorttext2.substring(j + prefixLength);
            }
          }
          if (best_common.length * 2 >= longtext2.length) {
            return [
              best_longtext_a,
              best_longtext_b,
              best_shorttext_a,
              best_shorttext_b,
              best_common
            ];
          } else {
            return null;
          }
        }
        var hm1 = diff_halfMatchI_(
          longtext,
          shorttext,
          Math.ceil(longtext.length / 4)
        );
        var hm2 = diff_halfMatchI_(
          longtext,
          shorttext,
          Math.ceil(longtext.length / 2)
        );
        var hm;
        if (!hm1 && !hm2) {
          return null;
        } else if (!hm2) {
          hm = hm1;
        } else if (!hm1) {
          hm = hm2;
        } else {
          hm = hm1[4].length > hm2[4].length ? hm1 : hm2;
        }
        var text1_a, text1_b, text2_a, text2_b;
        if (text1.length > text2.length) {
          text1_a = hm[0];
          text1_b = hm[1];
          text2_a = hm[2];
          text2_b = hm[3];
        } else {
          text2_a = hm[0];
          text2_b = hm[1];
          text1_a = hm[2];
          text1_b = hm[3];
        }
        var mid_common = hm[4];
        return [text1_a, text1_b, text2_a, text2_b, mid_common];
      }
      function diff_cleanupSemantic(diffs) {
        var changes = false;
        var equalities = [];
        var equalitiesLength = 0;
        var lastequality = null;
        var pointer = 0;
        var length_insertions1 = 0;
        var length_deletions1 = 0;
        var length_insertions2 = 0;
        var length_deletions2 = 0;
        while (pointer < diffs.length) {
          if (diffs[pointer][0] == DIFF_EQUAL) {
            equalities[equalitiesLength++] = pointer;
            length_insertions1 = length_insertions2;
            length_deletions1 = length_deletions2;
            length_insertions2 = 0;
            length_deletions2 = 0;
            lastequality = diffs[pointer][1];
          } else {
            if (diffs[pointer][0] == DIFF_INSERT) {
              length_insertions2 += diffs[pointer][1].length;
            } else {
              length_deletions2 += diffs[pointer][1].length;
            }
            if (lastequality && lastequality.length <= Math.max(length_insertions1, length_deletions1) && lastequality.length <= Math.max(length_insertions2, length_deletions2)) {
              diffs.splice(equalities[equalitiesLength - 1], 0, [
                DIFF_DELETE,
                lastequality
              ]);
              diffs[equalities[equalitiesLength - 1] + 1][0] = DIFF_INSERT;
              equalitiesLength--;
              equalitiesLength--;
              pointer = equalitiesLength > 0 ? equalities[equalitiesLength - 1] : -1;
              length_insertions1 = 0;
              length_deletions1 = 0;
              length_insertions2 = 0;
              length_deletions2 = 0;
              lastequality = null;
              changes = true;
            }
          }
          pointer++;
        }
        if (changes) {
          diff_cleanupMerge(diffs);
        }
        diff_cleanupSemanticLossless(diffs);
        pointer = 1;
        while (pointer < diffs.length) {
          if (diffs[pointer - 1][0] == DIFF_DELETE && diffs[pointer][0] == DIFF_INSERT) {
            var deletion = diffs[pointer - 1][1];
            var insertion = diffs[pointer][1];
            var overlap_length1 = diff_commonOverlap_(deletion, insertion);
            var overlap_length2 = diff_commonOverlap_(insertion, deletion);
            if (overlap_length1 >= overlap_length2) {
              if (overlap_length1 >= deletion.length / 2 || overlap_length1 >= insertion.length / 2) {
                diffs.splice(pointer, 0, [
                  DIFF_EQUAL,
                  insertion.substring(0, overlap_length1)
                ]);
                diffs[pointer - 1][1] = deletion.substring(
                  0,
                  deletion.length - overlap_length1
                );
                diffs[pointer + 1][1] = insertion.substring(overlap_length1);
                pointer++;
              }
            } else {
              if (overlap_length2 >= deletion.length / 2 || overlap_length2 >= insertion.length / 2) {
                diffs.splice(pointer, 0, [
                  DIFF_EQUAL,
                  deletion.substring(0, overlap_length2)
                ]);
                diffs[pointer - 1][0] = DIFF_INSERT;
                diffs[pointer - 1][1] = insertion.substring(
                  0,
                  insertion.length - overlap_length2
                );
                diffs[pointer + 1][0] = DIFF_DELETE;
                diffs[pointer + 1][1] = deletion.substring(overlap_length2);
                pointer++;
              }
            }
            pointer++;
          }
          pointer++;
        }
      }
      var nonAlphaNumericRegex_ = /[^a-zA-Z0-9]/;
      var whitespaceRegex_ = /\s/;
      var linebreakRegex_ = /[\r\n]/;
      var blanklineEndRegex_ = /\n\r?\n$/;
      var blanklineStartRegex_ = /^\r?\n\r?\n/;
      function diff_cleanupSemanticLossless(diffs) {
        function diff_cleanupSemanticScore_(one, two) {
          if (!one || !two) {
            return 6;
          }
          var char1 = one.charAt(one.length - 1);
          var char2 = two.charAt(0);
          var nonAlphaNumeric1 = char1.match(nonAlphaNumericRegex_);
          var nonAlphaNumeric2 = char2.match(nonAlphaNumericRegex_);
          var whitespace1 = nonAlphaNumeric1 && char1.match(whitespaceRegex_);
          var whitespace2 = nonAlphaNumeric2 && char2.match(whitespaceRegex_);
          var lineBreak1 = whitespace1 && char1.match(linebreakRegex_);
          var lineBreak2 = whitespace2 && char2.match(linebreakRegex_);
          var blankLine1 = lineBreak1 && one.match(blanklineEndRegex_);
          var blankLine2 = lineBreak2 && two.match(blanklineStartRegex_);
          if (blankLine1 || blankLine2) {
            return 5;
          } else if (lineBreak1 || lineBreak2) {
            return 4;
          } else if (nonAlphaNumeric1 && !whitespace1 && whitespace2) {
            return 3;
          } else if (whitespace1 || whitespace2) {
            return 2;
          } else if (nonAlphaNumeric1 || nonAlphaNumeric2) {
            return 1;
          }
          return 0;
        }
        var pointer = 1;
        while (pointer < diffs.length - 1) {
          if (diffs[pointer - 1][0] == DIFF_EQUAL && diffs[pointer + 1][0] == DIFF_EQUAL) {
            var equality1 = diffs[pointer - 1][1];
            var edit = diffs[pointer][1];
            var equality2 = diffs[pointer + 1][1];
            var commonOffset = diff_commonSuffix(equality1, edit);
            if (commonOffset) {
              var commonString = edit.substring(edit.length - commonOffset);
              equality1 = equality1.substring(0, equality1.length - commonOffset);
              edit = commonString + edit.substring(0, edit.length - commonOffset);
              equality2 = commonString + equality2;
            }
            var bestEquality1 = equality1;
            var bestEdit = edit;
            var bestEquality2 = equality2;
            var bestScore = diff_cleanupSemanticScore_(equality1, edit) + diff_cleanupSemanticScore_(edit, equality2);
            while (edit.charAt(0) === equality2.charAt(0)) {
              equality1 += edit.charAt(0);
              edit = edit.substring(1) + equality2.charAt(0);
              equality2 = equality2.substring(1);
              var score = diff_cleanupSemanticScore_(equality1, edit) + diff_cleanupSemanticScore_(edit, equality2);
              if (score >= bestScore) {
                bestScore = score;
                bestEquality1 = equality1;
                bestEdit = edit;
                bestEquality2 = equality2;
              }
            }
            if (diffs[pointer - 1][1] != bestEquality1) {
              if (bestEquality1) {
                diffs[pointer - 1][1] = bestEquality1;
              } else {
                diffs.splice(pointer - 1, 1);
                pointer--;
              }
              diffs[pointer][1] = bestEdit;
              if (bestEquality2) {
                diffs[pointer + 1][1] = bestEquality2;
              } else {
                diffs.splice(pointer + 1, 1);
                pointer--;
              }
            }
          }
          pointer++;
        }
      }
      function diff_cleanupMerge(diffs, fix_unicode) {
        diffs.push([DIFF_EQUAL, ""]);
        var pointer = 0;
        var count_delete = 0;
        var count_insert = 0;
        var text_delete = "";
        var text_insert = "";
        var commonlength;
        while (pointer < diffs.length) {
          if (pointer < diffs.length - 1 && !diffs[pointer][1]) {
            diffs.splice(pointer, 1);
            continue;
          }
          switch (diffs[pointer][0]) {
            case DIFF_INSERT:
              count_insert++;
              text_insert += diffs[pointer][1];
              pointer++;
              break;
            case DIFF_DELETE:
              count_delete++;
              text_delete += diffs[pointer][1];
              pointer++;
              break;
            case DIFF_EQUAL:
              var previous_equality = pointer - count_insert - count_delete - 1;
              if (fix_unicode) {
                if (previous_equality >= 0 && ends_with_pair_start(diffs[previous_equality][1])) {
                  var stray = diffs[previous_equality][1].slice(-1);
                  diffs[previous_equality][1] = diffs[previous_equality][1].slice(
                    0,
                    -1
                  );
                  text_delete = stray + text_delete;
                  text_insert = stray + text_insert;
                  if (!diffs[previous_equality][1]) {
                    diffs.splice(previous_equality, 1);
                    pointer--;
                    var k = previous_equality - 1;
                    if (diffs[k] && diffs[k][0] === DIFF_INSERT) {
                      count_insert++;
                      text_insert = diffs[k][1] + text_insert;
                      k--;
                    }
                    if (diffs[k] && diffs[k][0] === DIFF_DELETE) {
                      count_delete++;
                      text_delete = diffs[k][1] + text_delete;
                      k--;
                    }
                    previous_equality = k;
                  }
                }
                if (starts_with_pair_end(diffs[pointer][1])) {
                  var stray = diffs[pointer][1].charAt(0);
                  diffs[pointer][1] = diffs[pointer][1].slice(1);
                  text_delete += stray;
                  text_insert += stray;
                }
              }
              if (pointer < diffs.length - 1 && !diffs[pointer][1]) {
                diffs.splice(pointer, 1);
                break;
              }
              if (text_delete.length > 0 || text_insert.length > 0) {
                if (text_delete.length > 0 && text_insert.length > 0) {
                  commonlength = diff_commonPrefix(text_insert, text_delete);
                  if (commonlength !== 0) {
                    if (previous_equality >= 0) {
                      diffs[previous_equality][1] += text_insert.substring(
                        0,
                        commonlength
                      );
                    } else {
                      diffs.splice(0, 0, [
                        DIFF_EQUAL,
                        text_insert.substring(0, commonlength)
                      ]);
                      pointer++;
                    }
                    text_insert = text_insert.substring(commonlength);
                    text_delete = text_delete.substring(commonlength);
                  }
                  commonlength = diff_commonSuffix(text_insert, text_delete);
                  if (commonlength !== 0) {
                    diffs[pointer][1] = text_insert.substring(text_insert.length - commonlength) + diffs[pointer][1];
                    text_insert = text_insert.substring(
                      0,
                      text_insert.length - commonlength
                    );
                    text_delete = text_delete.substring(
                      0,
                      text_delete.length - commonlength
                    );
                  }
                }
                var n = count_insert + count_delete;
                if (text_delete.length === 0 && text_insert.length === 0) {
                  diffs.splice(pointer - n, n);
                  pointer = pointer - n;
                } else if (text_delete.length === 0) {
                  diffs.splice(pointer - n, n, [DIFF_INSERT, text_insert]);
                  pointer = pointer - n + 1;
                } else if (text_insert.length === 0) {
                  diffs.splice(pointer - n, n, [DIFF_DELETE, text_delete]);
                  pointer = pointer - n + 1;
                } else {
                  diffs.splice(
                    pointer - n,
                    n,
                    [DIFF_DELETE, text_delete],
                    [DIFF_INSERT, text_insert]
                  );
                  pointer = pointer - n + 2;
                }
              }
              if (pointer !== 0 && diffs[pointer - 1][0] === DIFF_EQUAL) {
                diffs[pointer - 1][1] += diffs[pointer][1];
                diffs.splice(pointer, 1);
              } else {
                pointer++;
              }
              count_insert = 0;
              count_delete = 0;
              text_delete = "";
              text_insert = "";
              break;
          }
        }
        if (diffs[diffs.length - 1][1] === "") {
          diffs.pop();
        }
        var changes = false;
        pointer = 1;
        while (pointer < diffs.length - 1) {
          if (diffs[pointer - 1][0] === DIFF_EQUAL && diffs[pointer + 1][0] === DIFF_EQUAL) {
            if (diffs[pointer][1].substring(
              diffs[pointer][1].length - diffs[pointer - 1][1].length
            ) === diffs[pointer - 1][1]) {
              diffs[pointer][1] = diffs[pointer - 1][1] + diffs[pointer][1].substring(
                0,
                diffs[pointer][1].length - diffs[pointer - 1][1].length
              );
              diffs[pointer + 1][1] = diffs[pointer - 1][1] + diffs[pointer + 1][1];
              diffs.splice(pointer - 1, 1);
              changes = true;
            } else if (diffs[pointer][1].substring(0, diffs[pointer + 1][1].length) == diffs[pointer + 1][1]) {
              diffs[pointer - 1][1] += diffs[pointer + 1][1];
              diffs[pointer][1] = diffs[pointer][1].substring(diffs[pointer + 1][1].length) + diffs[pointer + 1][1];
              diffs.splice(pointer + 1, 1);
              changes = true;
            }
          }
          pointer++;
        }
        if (changes) {
          diff_cleanupMerge(diffs, fix_unicode);
        }
      }
      function is_surrogate_pair_start(charCode) {
        return charCode >= 55296 && charCode <= 56319;
      }
      function is_surrogate_pair_end(charCode) {
        return charCode >= 56320 && charCode <= 57343;
      }
      function starts_with_pair_end(str) {
        return is_surrogate_pair_end(str.charCodeAt(0));
      }
      function ends_with_pair_start(str) {
        return is_surrogate_pair_start(str.charCodeAt(str.length - 1));
      }
      function remove_empty_tuples(tuples) {
        var ret = [];
        for (var i = 0; i < tuples.length; i++) {
          if (tuples[i][1].length > 0) {
            ret.push(tuples[i]);
          }
        }
        return ret;
      }
      function make_edit_splice(before, oldMiddle, newMiddle, after) {
        if (ends_with_pair_start(before) || starts_with_pair_end(after)) {
          return null;
        }
        return remove_empty_tuples([
          [DIFF_EQUAL, before],
          [DIFF_DELETE, oldMiddle],
          [DIFF_INSERT, newMiddle],
          [DIFF_EQUAL, after]
        ]);
      }
      function find_cursor_edit_diff(oldText, newText, cursor_pos) {
        var oldRange = typeof cursor_pos === "number" ? { index: cursor_pos, length: 0 } : cursor_pos.oldRange;
        var newRange = typeof cursor_pos === "number" ? null : cursor_pos.newRange;
        var oldLength = oldText.length;
        var newLength = newText.length;
        if (oldRange.length === 0 && (newRange === null || newRange.length === 0)) {
          var oldCursor = oldRange.index;
          var oldBefore = oldText.slice(0, oldCursor);
          var oldAfter = oldText.slice(oldCursor);
          var maybeNewCursor = newRange ? newRange.index : null;
          editBefore: {
            var newCursor = oldCursor + newLength - oldLength;
            if (maybeNewCursor !== null && maybeNewCursor !== newCursor) {
              break editBefore;
            }
            if (newCursor < 0 || newCursor > newLength) {
              break editBefore;
            }
            var newBefore = newText.slice(0, newCursor);
            var newAfter = newText.slice(newCursor);
            if (newAfter !== oldAfter) {
              break editBefore;
            }
            var prefixLength = Math.min(oldCursor, newCursor);
            var oldPrefix = oldBefore.slice(0, prefixLength);
            var newPrefix = newBefore.slice(0, prefixLength);
            if (oldPrefix !== newPrefix) {
              break editBefore;
            }
            var oldMiddle = oldBefore.slice(prefixLength);
            var newMiddle = newBefore.slice(prefixLength);
            return make_edit_splice(oldPrefix, oldMiddle, newMiddle, oldAfter);
          }
          editAfter: {
            if (maybeNewCursor !== null && maybeNewCursor !== oldCursor) {
              break editAfter;
            }
            var cursor = oldCursor;
            var newBefore = newText.slice(0, cursor);
            var newAfter = newText.slice(cursor);
            if (newBefore !== oldBefore) {
              break editAfter;
            }
            var suffixLength = Math.min(oldLength - cursor, newLength - cursor);
            var oldSuffix = oldAfter.slice(oldAfter.length - suffixLength);
            var newSuffix = newAfter.slice(newAfter.length - suffixLength);
            if (oldSuffix !== newSuffix) {
              break editAfter;
            }
            var oldMiddle = oldAfter.slice(0, oldAfter.length - suffixLength);
            var newMiddle = newAfter.slice(0, newAfter.length - suffixLength);
            return make_edit_splice(oldBefore, oldMiddle, newMiddle, oldSuffix);
          }
        }
        if (oldRange.length > 0 && newRange && newRange.length === 0) {
          replaceRange: {
            var oldPrefix = oldText.slice(0, oldRange.index);
            var oldSuffix = oldText.slice(oldRange.index + oldRange.length);
            var prefixLength = oldPrefix.length;
            var suffixLength = oldSuffix.length;
            if (newLength < prefixLength + suffixLength) {
              break replaceRange;
            }
            var newPrefix = newText.slice(0, prefixLength);
            var newSuffix = newText.slice(newLength - suffixLength);
            if (oldPrefix !== newPrefix || oldSuffix !== newSuffix) {
              break replaceRange;
            }
            var oldMiddle = oldText.slice(prefixLength, oldLength - suffixLength);
            var newMiddle = newText.slice(prefixLength, newLength - suffixLength);
            return make_edit_splice(oldPrefix, oldMiddle, newMiddle, oldSuffix);
          }
        }
        return null;
      }
      function diff(text1, text2, cursor_pos, cleanup2) {
        return diff_main(text1, text2, cursor_pos, cleanup2, true);
      }
      diff.INSERT = DIFF_INSERT;
      diff.DELETE = DIFF_DELETE;
      diff.EQUAL = DIFF_EQUAL;
      module2.exports = diff;
    }
  });

  // node_modules/lodash.clonedeep/index.js
  var require_lodash = __commonJS({
    "node_modules/lodash.clonedeep/index.js"(exports2, module2) {
      var LARGE_ARRAY_SIZE2 = 200;
      var HASH_UNDEFINED4 = "__lodash_hash_undefined__";
      var MAX_SAFE_INTEGER3 = 9007199254740991;
      var argsTag5 = "[object Arguments]";
      var arrayTag4 = "[object Array]";
      var boolTag5 = "[object Boolean]";
      var dateTag5 = "[object Date]";
      var errorTag4 = "[object Error]";
      var funcTag4 = "[object Function]";
      var genTag3 = "[object GeneratorFunction]";
      var mapTag7 = "[object Map]";
      var numberTag5 = "[object Number]";
      var objectTag6 = "[object Object]";
      var promiseTag2 = "[object Promise]";
      var regexpTag5 = "[object RegExp]";
      var setTag7 = "[object Set]";
      var stringTag5 = "[object String]";
      var symbolTag4 = "[object Symbol]";
      var weakMapTag4 = "[object WeakMap]";
      var arrayBufferTag5 = "[object ArrayBuffer]";
      var dataViewTag6 = "[object DataView]";
      var float32Tag4 = "[object Float32Array]";
      var float64Tag4 = "[object Float64Array]";
      var int8Tag4 = "[object Int8Array]";
      var int16Tag4 = "[object Int16Array]";
      var int32Tag4 = "[object Int32Array]";
      var uint8Tag4 = "[object Uint8Array]";
      var uint8ClampedTag4 = "[object Uint8ClampedArray]";
      var uint16Tag4 = "[object Uint16Array]";
      var uint32Tag4 = "[object Uint32Array]";
      var reRegExpChar2 = /[\\^$.*+?()[\]{}|]/g;
      var reFlags2 = /\w*$/;
      var reIsHostCtor2 = /^\[object .+?Constructor\]$/;
      var reIsUint2 = /^(?:0|[1-9]\d*)$/;
      var cloneableTags2 = {};
      cloneableTags2[argsTag5] = cloneableTags2[arrayTag4] = cloneableTags2[arrayBufferTag5] = cloneableTags2[dataViewTag6] = cloneableTags2[boolTag5] = cloneableTags2[dateTag5] = cloneableTags2[float32Tag4] = cloneableTags2[float64Tag4] = cloneableTags2[int8Tag4] = cloneableTags2[int16Tag4] = cloneableTags2[int32Tag4] = cloneableTags2[mapTag7] = cloneableTags2[numberTag5] = cloneableTags2[objectTag6] = cloneableTags2[regexpTag5] = cloneableTags2[setTag7] = cloneableTags2[stringTag5] = cloneableTags2[symbolTag4] = cloneableTags2[uint8Tag4] = cloneableTags2[uint8ClampedTag4] = cloneableTags2[uint16Tag4] = cloneableTags2[uint32Tag4] = true;
      cloneableTags2[errorTag4] = cloneableTags2[funcTag4] = cloneableTags2[weakMapTag4] = false;
      var freeGlobal2 = typeof global == "object" && global && global.Object === Object && global;
      var freeSelf2 = typeof self == "object" && self && self.Object === Object && self;
      var root2 = freeGlobal2 || freeSelf2 || Function("return this")();
      var freeExports4 = typeof exports2 == "object" && exports2 && !exports2.nodeType && exports2;
      var freeModule4 = freeExports4 && typeof module2 == "object" && module2 && !module2.nodeType && module2;
      var moduleExports4 = freeModule4 && freeModule4.exports === freeExports4;
      function addMapEntry(map, pair) {
        map.set(pair[0], pair[1]);
        return map;
      }
      function addSetEntry(set3, value) {
        set3.add(value);
        return set3;
      }
      function arrayEach2(array, iteratee) {
        var index = -1, length = array ? array.length : 0;
        while (++index < length) {
          if (iteratee(array[index], index, array) === false) {
            break;
          }
        }
        return array;
      }
      function arrayPush2(array, values) {
        var index = -1, length = values.length, offset = array.length;
        while (++index < length) {
          array[offset + index] = values[index];
        }
        return array;
      }
      function arrayReduce(array, iteratee, accumulator, initAccum) {
        var index = -1, length = array ? array.length : 0;
        if (initAccum && length) {
          accumulator = array[++index];
        }
        while (++index < length) {
          accumulator = iteratee(accumulator, array[index], index, array);
        }
        return accumulator;
      }
      function baseTimes2(n, iteratee) {
        var index = -1, result = Array(n);
        while (++index < n) {
          result[index] = iteratee(index);
        }
        return result;
      }
      function getValue2(object, key) {
        return object == null ? void 0 : object[key];
      }
      function isHostObject(value) {
        var result = false;
        if (value != null && typeof value.toString != "function") {
          try {
            result = !!(value + "");
          } catch (e) {
          }
        }
        return result;
      }
      function mapToArray2(map) {
        var index = -1, result = Array(map.size);
        map.forEach(function(value, key) {
          result[++index] = [key, value];
        });
        return result;
      }
      function overArg2(func, transform) {
        return function(arg) {
          return func(transform(arg));
        };
      }
      function setToArray2(set3) {
        var index = -1, result = Array(set3.size);
        set3.forEach(function(value) {
          result[++index] = value;
        });
        return result;
      }
      var arrayProto2 = Array.prototype;
      var funcProto4 = Function.prototype;
      var objectProto17 = Object.prototype;
      var coreJsData2 = root2["__core-js_shared__"];
      var maskSrcKey2 = function() {
        var uid2 = /[^.]+$/.exec(coreJsData2 && coreJsData2.keys && coreJsData2.keys.IE_PROTO || "");
        return uid2 ? "Symbol(src)_1." + uid2 : "";
      }();
      var funcToString4 = funcProto4.toString;
      var hasOwnProperty16 = objectProto17.hasOwnProperty;
      var objectToString3 = objectProto17.toString;
      var reIsNative2 = RegExp(
        "^" + funcToString4.call(hasOwnProperty16).replace(reRegExpChar2, "\\$&").replace(/hasOwnProperty|(function).*?(?=\\\()| for .+?(?=\\\])/g, "$1.*?") + "$"
      );
      var Buffer4 = moduleExports4 ? root2.Buffer : void 0;
      var Symbol3 = root2.Symbol;
      var Uint8Array3 = root2.Uint8Array;
      var getPrototype2 = overArg2(Object.getPrototypeOf, Object);
      var objectCreate2 = Object.create;
      var propertyIsEnumerable3 = objectProto17.propertyIsEnumerable;
      var splice2 = arrayProto2.splice;
      var nativeGetSymbols3 = Object.getOwnPropertySymbols;
      var nativeIsBuffer2 = Buffer4 ? Buffer4.isBuffer : void 0;
      var nativeKeys2 = overArg2(Object.keys, Object);
      var DataView2 = getNative2(root2, "DataView");
      var Map3 = getNative2(root2, "Map");
      var Promise3 = getNative2(root2, "Promise");
      var Set3 = getNative2(root2, "Set");
      var WeakMap3 = getNative2(root2, "WeakMap");
      var nativeCreate2 = getNative2(Object, "create");
      var dataViewCtorString2 = toSource2(DataView2);
      var mapCtorString2 = toSource2(Map3);
      var promiseCtorString2 = toSource2(Promise3);
      var setCtorString2 = toSource2(Set3);
      var weakMapCtorString2 = toSource2(WeakMap3);
      var symbolProto3 = Symbol3 ? Symbol3.prototype : void 0;
      var symbolValueOf3 = symbolProto3 ? symbolProto3.valueOf : void 0;
      function Hash2(entries) {
        var index = -1, length = entries ? entries.length : 0;
        this.clear();
        while (++index < length) {
          var entry = entries[index];
          this.set(entry[0], entry[1]);
        }
      }
      function hashClear2() {
        this.__data__ = nativeCreate2 ? nativeCreate2(null) : {};
      }
      function hashDelete2(key) {
        return this.has(key) && delete this.__data__[key];
      }
      function hashGet2(key) {
        var data2 = this.__data__;
        if (nativeCreate2) {
          var result = data2[key];
          return result === HASH_UNDEFINED4 ? void 0 : result;
        }
        return hasOwnProperty16.call(data2, key) ? data2[key] : void 0;
      }
      function hashHas2(key) {
        var data2 = this.__data__;
        return nativeCreate2 ? data2[key] !== void 0 : hasOwnProperty16.call(data2, key);
      }
      function hashSet2(key, value) {
        var data2 = this.__data__;
        data2[key] = nativeCreate2 && value === void 0 ? HASH_UNDEFINED4 : value;
        return this;
      }
      Hash2.prototype.clear = hashClear2;
      Hash2.prototype["delete"] = hashDelete2;
      Hash2.prototype.get = hashGet2;
      Hash2.prototype.has = hashHas2;
      Hash2.prototype.set = hashSet2;
      function ListCache2(entries) {
        var index = -1, length = entries ? entries.length : 0;
        this.clear();
        while (++index < length) {
          var entry = entries[index];
          this.set(entry[0], entry[1]);
        }
      }
      function listCacheClear2() {
        this.__data__ = [];
      }
      function listCacheDelete2(key) {
        var data2 = this.__data__, index = assocIndexOf2(data2, key);
        if (index < 0) {
          return false;
        }
        var lastIndex = data2.length - 1;
        if (index == lastIndex) {
          data2.pop();
        } else {
          splice2.call(data2, index, 1);
        }
        return true;
      }
      function listCacheGet2(key) {
        var data2 = this.__data__, index = assocIndexOf2(data2, key);
        return index < 0 ? void 0 : data2[index][1];
      }
      function listCacheHas2(key) {
        return assocIndexOf2(this.__data__, key) > -1;
      }
      function listCacheSet2(key, value) {
        var data2 = this.__data__, index = assocIndexOf2(data2, key);
        if (index < 0) {
          data2.push([key, value]);
        } else {
          data2[index][1] = value;
        }
        return this;
      }
      ListCache2.prototype.clear = listCacheClear2;
      ListCache2.prototype["delete"] = listCacheDelete2;
      ListCache2.prototype.get = listCacheGet2;
      ListCache2.prototype.has = listCacheHas2;
      ListCache2.prototype.set = listCacheSet2;
      function MapCache2(entries) {
        var index = -1, length = entries ? entries.length : 0;
        this.clear();
        while (++index < length) {
          var entry = entries[index];
          this.set(entry[0], entry[1]);
        }
      }
      function mapCacheClear2() {
        this.__data__ = {
          "hash": new Hash2(),
          "map": new (Map3 || ListCache2)(),
          "string": new Hash2()
        };
      }
      function mapCacheDelete2(key) {
        return getMapData2(this, key)["delete"](key);
      }
      function mapCacheGet2(key) {
        return getMapData2(this, key).get(key);
      }
      function mapCacheHas2(key) {
        return getMapData2(this, key).has(key);
      }
      function mapCacheSet2(key, value) {
        getMapData2(this, key).set(key, value);
        return this;
      }
      MapCache2.prototype.clear = mapCacheClear2;
      MapCache2.prototype["delete"] = mapCacheDelete2;
      MapCache2.prototype.get = mapCacheGet2;
      MapCache2.prototype.has = mapCacheHas2;
      MapCache2.prototype.set = mapCacheSet2;
      function Stack2(entries) {
        this.__data__ = new ListCache2(entries);
      }
      function stackClear2() {
        this.__data__ = new ListCache2();
      }
      function stackDelete2(key) {
        return this.__data__["delete"](key);
      }
      function stackGet2(key) {
        return this.__data__.get(key);
      }
      function stackHas2(key) {
        return this.__data__.has(key);
      }
      function stackSet2(key, value) {
        var cache = this.__data__;
        if (cache instanceof ListCache2) {
          var pairs = cache.__data__;
          if (!Map3 || pairs.length < LARGE_ARRAY_SIZE2 - 1) {
            pairs.push([key, value]);
            return this;
          }
          cache = this.__data__ = new MapCache2(pairs);
        }
        cache.set(key, value);
        return this;
      }
      Stack2.prototype.clear = stackClear2;
      Stack2.prototype["delete"] = stackDelete2;
      Stack2.prototype.get = stackGet2;
      Stack2.prototype.has = stackHas2;
      Stack2.prototype.set = stackSet2;
      function arrayLikeKeys2(value, inherited) {
        var result = isArray4(value) || isArguments2(value) ? baseTimes2(value.length, String) : [];
        var length = result.length, skipIndexes = !!length;
        for (var key in value) {
          if ((inherited || hasOwnProperty16.call(value, key)) && !(skipIndexes && (key == "length" || isIndex2(key, length)))) {
            result.push(key);
          }
        }
        return result;
      }
      function assignValue2(object, key, value) {
        var objValue = object[key];
        if (!(hasOwnProperty16.call(object, key) && eq2(objValue, value)) || value === void 0 && !(key in object)) {
          object[key] = value;
        }
      }
      function assocIndexOf2(array, key) {
        var length = array.length;
        while (length--) {
          if (eq2(array[length][0], key)) {
            return length;
          }
        }
        return -1;
      }
      function baseAssign2(object, source) {
        return object && copyObject2(source, keys2(source), object);
      }
      function baseClone2(value, isDeep, isFull, customizer, key, object, stack) {
        var result;
        if (customizer) {
          result = object ? customizer(value, key, object, stack) : customizer(value);
        }
        if (result !== void 0) {
          return result;
        }
        if (!isObject4(value)) {
          return value;
        }
        var isArr = isArray4(value);
        if (isArr) {
          result = initCloneArray2(value);
          if (!isDeep) {
            return copyArray2(value, result);
          }
        } else {
          var tag = getTag2(value), isFunc = tag == funcTag4 || tag == genTag3;
          if (isBuffer3(value)) {
            return cloneBuffer2(value, isDeep);
          }
          if (tag == objectTag6 || tag == argsTag5 || isFunc && !object) {
            if (isHostObject(value)) {
              return object ? value : {};
            }
            result = initCloneObject2(isFunc ? {} : value);
            if (!isDeep) {
              return copySymbols2(value, baseAssign2(result, value));
            }
          } else {
            if (!cloneableTags2[tag]) {
              return object ? value : {};
            }
            result = initCloneByTag2(value, tag, baseClone2, isDeep);
          }
        }
        stack || (stack = new Stack2());
        var stacked = stack.get(value);
        if (stacked) {
          return stacked;
        }
        stack.set(value, result);
        if (!isArr) {
          var props = isFull ? getAllKeys2(value) : keys2(value);
        }
        arrayEach2(props || value, function(subValue, key2) {
          if (props) {
            key2 = subValue;
            subValue = value[key2];
          }
          assignValue2(result, key2, baseClone2(subValue, isDeep, isFull, customizer, key2, value, stack));
        });
        return result;
      }
      function baseCreate2(proto) {
        return isObject4(proto) ? objectCreate2(proto) : {};
      }
      function baseGetAllKeys2(object, keysFunc, symbolsFunc) {
        var result = keysFunc(object);
        return isArray4(object) ? result : arrayPush2(result, symbolsFunc(object));
      }
      function baseGetTag2(value) {
        return objectToString3.call(value);
      }
      function baseIsNative2(value) {
        if (!isObject4(value) || isMasked2(value)) {
          return false;
        }
        var pattern = isFunction4(value) || isHostObject(value) ? reIsNative2 : reIsHostCtor2;
        return pattern.test(toSource2(value));
      }
      function baseKeys2(object) {
        if (!isPrototype2(object)) {
          return nativeKeys2(object);
        }
        var result = [];
        for (var key in Object(object)) {
          if (hasOwnProperty16.call(object, key) && key != "constructor") {
            result.push(key);
          }
        }
        return result;
      }
      function cloneBuffer2(buffer, isDeep) {
        if (isDeep) {
          return buffer.slice();
        }
        var result = new buffer.constructor(buffer.length);
        buffer.copy(result);
        return result;
      }
      function cloneArrayBuffer2(arrayBuffer) {
        var result = new arrayBuffer.constructor(arrayBuffer.byteLength);
        new Uint8Array3(result).set(new Uint8Array3(arrayBuffer));
        return result;
      }
      function cloneDataView2(dataView, isDeep) {
        var buffer = isDeep ? cloneArrayBuffer2(dataView.buffer) : dataView.buffer;
        return new dataView.constructor(buffer, dataView.byteOffset, dataView.byteLength);
      }
      function cloneMap(map, isDeep, cloneFunc) {
        var array = isDeep ? cloneFunc(mapToArray2(map), true) : mapToArray2(map);
        return arrayReduce(array, addMapEntry, new map.constructor());
      }
      function cloneRegExp2(regexp) {
        var result = new regexp.constructor(regexp.source, reFlags2.exec(regexp));
        result.lastIndex = regexp.lastIndex;
        return result;
      }
      function cloneSet(set3, isDeep, cloneFunc) {
        var array = isDeep ? cloneFunc(setToArray2(set3), true) : setToArray2(set3);
        return arrayReduce(array, addSetEntry, new set3.constructor());
      }
      function cloneSymbol2(symbol) {
        return symbolValueOf3 ? Object(symbolValueOf3.call(symbol)) : {};
      }
      function cloneTypedArray2(typedArray, isDeep) {
        var buffer = isDeep ? cloneArrayBuffer2(typedArray.buffer) : typedArray.buffer;
        return new typedArray.constructor(buffer, typedArray.byteOffset, typedArray.length);
      }
      function copyArray2(source, array) {
        var index = -1, length = source.length;
        array || (array = Array(length));
        while (++index < length) {
          array[index] = source[index];
        }
        return array;
      }
      function copyObject2(source, props, object, customizer) {
        object || (object = {});
        var index = -1, length = props.length;
        while (++index < length) {
          var key = props[index];
          var newValue = customizer ? customizer(object[key], source[key], key, object, source) : void 0;
          assignValue2(object, key, newValue === void 0 ? source[key] : newValue);
        }
        return object;
      }
      function copySymbols2(source, object) {
        return copyObject2(source, getSymbols2(source), object);
      }
      function getAllKeys2(object) {
        return baseGetAllKeys2(object, keys2, getSymbols2);
      }
      function getMapData2(map, key) {
        var data2 = map.__data__;
        return isKeyable2(key) ? data2[typeof key == "string" ? "string" : "hash"] : data2.map;
      }
      function getNative2(object, key) {
        var value = getValue2(object, key);
        return baseIsNative2(value) ? value : void 0;
      }
      var getSymbols2 = nativeGetSymbols3 ? overArg2(nativeGetSymbols3, Object) : stubArray2;
      var getTag2 = baseGetTag2;
      if (DataView2 && getTag2(new DataView2(new ArrayBuffer(1))) != dataViewTag6 || Map3 && getTag2(new Map3()) != mapTag7 || Promise3 && getTag2(Promise3.resolve()) != promiseTag2 || Set3 && getTag2(new Set3()) != setTag7 || WeakMap3 && getTag2(new WeakMap3()) != weakMapTag4) {
        getTag2 = function(value) {
          var result = objectToString3.call(value), Ctor = result == objectTag6 ? value.constructor : void 0, ctorString = Ctor ? toSource2(Ctor) : void 0;
          if (ctorString) {
            switch (ctorString) {
              case dataViewCtorString2:
                return dataViewTag6;
              case mapCtorString2:
                return mapTag7;
              case promiseCtorString2:
                return promiseTag2;
              case setCtorString2:
                return setTag7;
              case weakMapCtorString2:
                return weakMapTag4;
            }
          }
          return result;
        };
      }
      function initCloneArray2(array) {
        var length = array.length, result = array.constructor(length);
        if (length && typeof array[0] == "string" && hasOwnProperty16.call(array, "index")) {
          result.index = array.index;
          result.input = array.input;
        }
        return result;
      }
      function initCloneObject2(object) {
        return typeof object.constructor == "function" && !isPrototype2(object) ? baseCreate2(getPrototype2(object)) : {};
      }
      function initCloneByTag2(object, tag, cloneFunc, isDeep) {
        var Ctor = object.constructor;
        switch (tag) {
          case arrayBufferTag5:
            return cloneArrayBuffer2(object);
          case boolTag5:
          case dateTag5:
            return new Ctor(+object);
          case dataViewTag6:
            return cloneDataView2(object, isDeep);
          case float32Tag4:
          case float64Tag4:
          case int8Tag4:
          case int16Tag4:
          case int32Tag4:
          case uint8Tag4:
          case uint8ClampedTag4:
          case uint16Tag4:
          case uint32Tag4:
            return cloneTypedArray2(object, isDeep);
          case mapTag7:
            return cloneMap(object, isDeep, cloneFunc);
          case numberTag5:
          case stringTag5:
            return new Ctor(object);
          case regexpTag5:
            return cloneRegExp2(object);
          case setTag7:
            return cloneSet(object, isDeep, cloneFunc);
          case symbolTag4:
            return cloneSymbol2(object);
        }
      }
      function isIndex2(value, length) {
        length = length == null ? MAX_SAFE_INTEGER3 : length;
        return !!length && (typeof value == "number" || reIsUint2.test(value)) && (value > -1 && value % 1 == 0 && value < length);
      }
      function isKeyable2(value) {
        var type = typeof value;
        return type == "string" || type == "number" || type == "symbol" || type == "boolean" ? value !== "__proto__" : value === null;
      }
      function isMasked2(func) {
        return !!maskSrcKey2 && maskSrcKey2 in func;
      }
      function isPrototype2(value) {
        var Ctor = value && value.constructor, proto = typeof Ctor == "function" && Ctor.prototype || objectProto17;
        return value === proto;
      }
      function toSource2(func) {
        if (func != null) {
          try {
            return funcToString4.call(func);
          } catch (e) {
          }
          try {
            return func + "";
          } catch (e) {
          }
        }
        return "";
      }
      function cloneDeep2(value) {
        return baseClone2(value, true, true);
      }
      function eq2(value, other) {
        return value === other || value !== value && other !== other;
      }
      function isArguments2(value) {
        return isArrayLikeObject2(value) && hasOwnProperty16.call(value, "callee") && (!propertyIsEnumerable3.call(value, "callee") || objectToString3.call(value) == argsTag5);
      }
      var isArray4 = Array.isArray;
      function isArrayLike2(value) {
        return value != null && isLength2(value.length) && !isFunction4(value);
      }
      function isArrayLikeObject2(value) {
        return isObjectLike2(value) && isArrayLike2(value);
      }
      var isBuffer3 = nativeIsBuffer2 || stubFalse2;
      function isFunction4(value) {
        var tag = isObject4(value) ? objectToString3.call(value) : "";
        return tag == funcTag4 || tag == genTag3;
      }
      function isLength2(value) {
        return typeof value == "number" && value > -1 && value % 1 == 0 && value <= MAX_SAFE_INTEGER3;
      }
      function isObject4(value) {
        var type = typeof value;
        return !!value && (type == "object" || type == "function");
      }
      function isObjectLike2(value) {
        return !!value && typeof value == "object";
      }
      function keys2(object) {
        return isArrayLike2(object) ? arrayLikeKeys2(object) : baseKeys2(object);
      }
      function stubArray2() {
        return [];
      }
      function stubFalse2() {
        return false;
      }
      module2.exports = cloneDeep2;
    }
  });

  // node_modules/lodash.isequal/index.js
  var require_lodash2 = __commonJS({
    "node_modules/lodash.isequal/index.js"(exports2, module2) {
      var LARGE_ARRAY_SIZE2 = 200;
      var HASH_UNDEFINED4 = "__lodash_hash_undefined__";
      var COMPARE_PARTIAL_FLAG5 = 1;
      var COMPARE_UNORDERED_FLAG3 = 2;
      var MAX_SAFE_INTEGER3 = 9007199254740991;
      var argsTag5 = "[object Arguments]";
      var arrayTag4 = "[object Array]";
      var asyncTag2 = "[object AsyncFunction]";
      var boolTag5 = "[object Boolean]";
      var dateTag5 = "[object Date]";
      var errorTag4 = "[object Error]";
      var funcTag4 = "[object Function]";
      var genTag3 = "[object GeneratorFunction]";
      var mapTag7 = "[object Map]";
      var numberTag5 = "[object Number]";
      var nullTag2 = "[object Null]";
      var objectTag6 = "[object Object]";
      var promiseTag2 = "[object Promise]";
      var proxyTag2 = "[object Proxy]";
      var regexpTag5 = "[object RegExp]";
      var setTag7 = "[object Set]";
      var stringTag5 = "[object String]";
      var symbolTag4 = "[object Symbol]";
      var undefinedTag2 = "[object Undefined]";
      var weakMapTag4 = "[object WeakMap]";
      var arrayBufferTag5 = "[object ArrayBuffer]";
      var dataViewTag6 = "[object DataView]";
      var float32Tag4 = "[object Float32Array]";
      var float64Tag4 = "[object Float64Array]";
      var int8Tag4 = "[object Int8Array]";
      var int16Tag4 = "[object Int16Array]";
      var int32Tag4 = "[object Int32Array]";
      var uint8Tag4 = "[object Uint8Array]";
      var uint8ClampedTag4 = "[object Uint8ClampedArray]";
      var uint16Tag4 = "[object Uint16Array]";
      var uint32Tag4 = "[object Uint32Array]";
      var reRegExpChar2 = /[\\^$.*+?()[\]{}|]/g;
      var reIsHostCtor2 = /^\[object .+?Constructor\]$/;
      var reIsUint2 = /^(?:0|[1-9]\d*)$/;
      var typedArrayTags2 = {};
      typedArrayTags2[float32Tag4] = typedArrayTags2[float64Tag4] = typedArrayTags2[int8Tag4] = typedArrayTags2[int16Tag4] = typedArrayTags2[int32Tag4] = typedArrayTags2[uint8Tag4] = typedArrayTags2[uint8ClampedTag4] = typedArrayTags2[uint16Tag4] = typedArrayTags2[uint32Tag4] = true;
      typedArrayTags2[argsTag5] = typedArrayTags2[arrayTag4] = typedArrayTags2[arrayBufferTag5] = typedArrayTags2[boolTag5] = typedArrayTags2[dataViewTag6] = typedArrayTags2[dateTag5] = typedArrayTags2[errorTag4] = typedArrayTags2[funcTag4] = typedArrayTags2[mapTag7] = typedArrayTags2[numberTag5] = typedArrayTags2[objectTag6] = typedArrayTags2[regexpTag5] = typedArrayTags2[setTag7] = typedArrayTags2[stringTag5] = typedArrayTags2[weakMapTag4] = false;
      var freeGlobal2 = typeof global == "object" && global && global.Object === Object && global;
      var freeSelf2 = typeof self == "object" && self && self.Object === Object && self;
      var root2 = freeGlobal2 || freeSelf2 || Function("return this")();
      var freeExports4 = typeof exports2 == "object" && exports2 && !exports2.nodeType && exports2;
      var freeModule4 = freeExports4 && typeof module2 == "object" && module2 && !module2.nodeType && module2;
      var moduleExports4 = freeModule4 && freeModule4.exports === freeExports4;
      var freeProcess2 = moduleExports4 && freeGlobal2.process;
      var nodeUtil2 = function() {
        try {
          return freeProcess2 && freeProcess2.binding && freeProcess2.binding("util");
        } catch (e) {
        }
      }();
      var nodeIsTypedArray2 = nodeUtil2 && nodeUtil2.isTypedArray;
      function arrayFilter2(array, predicate) {
        var index = -1, length = array == null ? 0 : array.length, resIndex = 0, result = [];
        while (++index < length) {
          var value = array[index];
          if (predicate(value, index, array)) {
            result[resIndex++] = value;
          }
        }
        return result;
      }
      function arrayPush2(array, values) {
        var index = -1, length = values.length, offset = array.length;
        while (++index < length) {
          array[offset + index] = values[index];
        }
        return array;
      }
      function arraySome2(array, predicate) {
        var index = -1, length = array == null ? 0 : array.length;
        while (++index < length) {
          if (predicate(array[index], index, array)) {
            return true;
          }
        }
        return false;
      }
      function baseTimes2(n, iteratee) {
        var index = -1, result = Array(n);
        while (++index < n) {
          result[index] = iteratee(index);
        }
        return result;
      }
      function baseUnary2(func) {
        return function(value) {
          return func(value);
        };
      }
      function cacheHas2(cache, key) {
        return cache.has(key);
      }
      function getValue2(object, key) {
        return object == null ? void 0 : object[key];
      }
      function mapToArray2(map) {
        var index = -1, result = Array(map.size);
        map.forEach(function(value, key) {
          result[++index] = [key, value];
        });
        return result;
      }
      function overArg2(func, transform) {
        return function(arg) {
          return func(transform(arg));
        };
      }
      function setToArray2(set3) {
        var index = -1, result = Array(set3.size);
        set3.forEach(function(value) {
          result[++index] = value;
        });
        return result;
      }
      var arrayProto2 = Array.prototype;
      var funcProto4 = Function.prototype;
      var objectProto17 = Object.prototype;
      var coreJsData2 = root2["__core-js_shared__"];
      var funcToString4 = funcProto4.toString;
      var hasOwnProperty16 = objectProto17.hasOwnProperty;
      var maskSrcKey2 = function() {
        var uid2 = /[^.]+$/.exec(coreJsData2 && coreJsData2.keys && coreJsData2.keys.IE_PROTO || "");
        return uid2 ? "Symbol(src)_1." + uid2 : "";
      }();
      var nativeObjectToString3 = objectProto17.toString;
      var reIsNative2 = RegExp(
        "^" + funcToString4.call(hasOwnProperty16).replace(reRegExpChar2, "\\$&").replace(/hasOwnProperty|(function).*?(?=\\\()| for .+?(?=\\\])/g, "$1.*?") + "$"
      );
      var Buffer4 = moduleExports4 ? root2.Buffer : void 0;
      var Symbol3 = root2.Symbol;
      var Uint8Array3 = root2.Uint8Array;
      var propertyIsEnumerable3 = objectProto17.propertyIsEnumerable;
      var splice2 = arrayProto2.splice;
      var symToStringTag3 = Symbol3 ? Symbol3.toStringTag : void 0;
      var nativeGetSymbols3 = Object.getOwnPropertySymbols;
      var nativeIsBuffer2 = Buffer4 ? Buffer4.isBuffer : void 0;
      var nativeKeys2 = overArg2(Object.keys, Object);
      var DataView2 = getNative2(root2, "DataView");
      var Map3 = getNative2(root2, "Map");
      var Promise3 = getNative2(root2, "Promise");
      var Set3 = getNative2(root2, "Set");
      var WeakMap3 = getNative2(root2, "WeakMap");
      var nativeCreate2 = getNative2(Object, "create");
      var dataViewCtorString2 = toSource2(DataView2);
      var mapCtorString2 = toSource2(Map3);
      var promiseCtorString2 = toSource2(Promise3);
      var setCtorString2 = toSource2(Set3);
      var weakMapCtorString2 = toSource2(WeakMap3);
      var symbolProto3 = Symbol3 ? Symbol3.prototype : void 0;
      var symbolValueOf3 = symbolProto3 ? symbolProto3.valueOf : void 0;
      function Hash2(entries) {
        var index = -1, length = entries == null ? 0 : entries.length;
        this.clear();
        while (++index < length) {
          var entry = entries[index];
          this.set(entry[0], entry[1]);
        }
      }
      function hashClear2() {
        this.__data__ = nativeCreate2 ? nativeCreate2(null) : {};
        this.size = 0;
      }
      function hashDelete2(key) {
        var result = this.has(key) && delete this.__data__[key];
        this.size -= result ? 1 : 0;
        return result;
      }
      function hashGet2(key) {
        var data2 = this.__data__;
        if (nativeCreate2) {
          var result = data2[key];
          return result === HASH_UNDEFINED4 ? void 0 : result;
        }
        return hasOwnProperty16.call(data2, key) ? data2[key] : void 0;
      }
      function hashHas2(key) {
        var data2 = this.__data__;
        return nativeCreate2 ? data2[key] !== void 0 : hasOwnProperty16.call(data2, key);
      }
      function hashSet2(key, value) {
        var data2 = this.__data__;
        this.size += this.has(key) ? 0 : 1;
        data2[key] = nativeCreate2 && value === void 0 ? HASH_UNDEFINED4 : value;
        return this;
      }
      Hash2.prototype.clear = hashClear2;
      Hash2.prototype["delete"] = hashDelete2;
      Hash2.prototype.get = hashGet2;
      Hash2.prototype.has = hashHas2;
      Hash2.prototype.set = hashSet2;
      function ListCache2(entries) {
        var index = -1, length = entries == null ? 0 : entries.length;
        this.clear();
        while (++index < length) {
          var entry = entries[index];
          this.set(entry[0], entry[1]);
        }
      }
      function listCacheClear2() {
        this.__data__ = [];
        this.size = 0;
      }
      function listCacheDelete2(key) {
        var data2 = this.__data__, index = assocIndexOf2(data2, key);
        if (index < 0) {
          return false;
        }
        var lastIndex = data2.length - 1;
        if (index == lastIndex) {
          data2.pop();
        } else {
          splice2.call(data2, index, 1);
        }
        --this.size;
        return true;
      }
      function listCacheGet2(key) {
        var data2 = this.__data__, index = assocIndexOf2(data2, key);
        return index < 0 ? void 0 : data2[index][1];
      }
      function listCacheHas2(key) {
        return assocIndexOf2(this.__data__, key) > -1;
      }
      function listCacheSet2(key, value) {
        var data2 = this.__data__, index = assocIndexOf2(data2, key);
        if (index < 0) {
          ++this.size;
          data2.push([key, value]);
        } else {
          data2[index][1] = value;
        }
        return this;
      }
      ListCache2.prototype.clear = listCacheClear2;
      ListCache2.prototype["delete"] = listCacheDelete2;
      ListCache2.prototype.get = listCacheGet2;
      ListCache2.prototype.has = listCacheHas2;
      ListCache2.prototype.set = listCacheSet2;
      function MapCache2(entries) {
        var index = -1, length = entries == null ? 0 : entries.length;
        this.clear();
        while (++index < length) {
          var entry = entries[index];
          this.set(entry[0], entry[1]);
        }
      }
      function mapCacheClear2() {
        this.size = 0;
        this.__data__ = {
          "hash": new Hash2(),
          "map": new (Map3 || ListCache2)(),
          "string": new Hash2()
        };
      }
      function mapCacheDelete2(key) {
        var result = getMapData2(this, key)["delete"](key);
        this.size -= result ? 1 : 0;
        return result;
      }
      function mapCacheGet2(key) {
        return getMapData2(this, key).get(key);
      }
      function mapCacheHas2(key) {
        return getMapData2(this, key).has(key);
      }
      function mapCacheSet2(key, value) {
        var data2 = getMapData2(this, key), size2 = data2.size;
        data2.set(key, value);
        this.size += data2.size == size2 ? 0 : 1;
        return this;
      }
      MapCache2.prototype.clear = mapCacheClear2;
      MapCache2.prototype["delete"] = mapCacheDelete2;
      MapCache2.prototype.get = mapCacheGet2;
      MapCache2.prototype.has = mapCacheHas2;
      MapCache2.prototype.set = mapCacheSet2;
      function SetCache2(values) {
        var index = -1, length = values == null ? 0 : values.length;
        this.__data__ = new MapCache2();
        while (++index < length) {
          this.add(values[index]);
        }
      }
      function setCacheAdd2(value) {
        this.__data__.set(value, HASH_UNDEFINED4);
        return this;
      }
      function setCacheHas2(value) {
        return this.__data__.has(value);
      }
      SetCache2.prototype.add = SetCache2.prototype.push = setCacheAdd2;
      SetCache2.prototype.has = setCacheHas2;
      function Stack2(entries) {
        var data2 = this.__data__ = new ListCache2(entries);
        this.size = data2.size;
      }
      function stackClear2() {
        this.__data__ = new ListCache2();
        this.size = 0;
      }
      function stackDelete2(key) {
        var data2 = this.__data__, result = data2["delete"](key);
        this.size = data2.size;
        return result;
      }
      function stackGet2(key) {
        return this.__data__.get(key);
      }
      function stackHas2(key) {
        return this.__data__.has(key);
      }
      function stackSet2(key, value) {
        var data2 = this.__data__;
        if (data2 instanceof ListCache2) {
          var pairs = data2.__data__;
          if (!Map3 || pairs.length < LARGE_ARRAY_SIZE2 - 1) {
            pairs.push([key, value]);
            this.size = ++data2.size;
            return this;
          }
          data2 = this.__data__ = new MapCache2(pairs);
        }
        data2.set(key, value);
        this.size = data2.size;
        return this;
      }
      Stack2.prototype.clear = stackClear2;
      Stack2.prototype["delete"] = stackDelete2;
      Stack2.prototype.get = stackGet2;
      Stack2.prototype.has = stackHas2;
      Stack2.prototype.set = stackSet2;
      function arrayLikeKeys2(value, inherited) {
        var isArr = isArray4(value), isArg = !isArr && isArguments2(value), isBuff = !isArr && !isArg && isBuffer3(value), isType = !isArr && !isArg && !isBuff && isTypedArray3(value), skipIndexes = isArr || isArg || isBuff || isType, result = skipIndexes ? baseTimes2(value.length, String) : [], length = result.length;
        for (var key in value) {
          if ((inherited || hasOwnProperty16.call(value, key)) && !(skipIndexes && // Safari 9 has enumerable `arguments.length` in strict mode.
          (key == "length" || // Node.js 0.10 has enumerable non-index properties on buffers.
          isBuff && (key == "offset" || key == "parent") || // PhantomJS 2 has enumerable non-index properties on typed arrays.
          isType && (key == "buffer" || key == "byteLength" || key == "byteOffset") || // Skip index properties.
          isIndex2(key, length)))) {
            result.push(key);
          }
        }
        return result;
      }
      function assocIndexOf2(array, key) {
        var length = array.length;
        while (length--) {
          if (eq2(array[length][0], key)) {
            return length;
          }
        }
        return -1;
      }
      function baseGetAllKeys2(object, keysFunc, symbolsFunc) {
        var result = keysFunc(object);
        return isArray4(object) ? result : arrayPush2(result, symbolsFunc(object));
      }
      function baseGetTag2(value) {
        if (value == null) {
          return value === void 0 ? undefinedTag2 : nullTag2;
        }
        return symToStringTag3 && symToStringTag3 in Object(value) ? getRawTag2(value) : objectToString3(value);
      }
      function baseIsArguments2(value) {
        return isObjectLike2(value) && baseGetTag2(value) == argsTag5;
      }
      function baseIsEqual2(value, other, bitmask, customizer, stack) {
        if (value === other) {
          return true;
        }
        if (value == null || other == null || !isObjectLike2(value) && !isObjectLike2(other)) {
          return value !== value && other !== other;
        }
        return baseIsEqualDeep2(value, other, bitmask, customizer, baseIsEqual2, stack);
      }
      function baseIsEqualDeep2(object, other, bitmask, customizer, equalFunc, stack) {
        var objIsArr = isArray4(object), othIsArr = isArray4(other), objTag = objIsArr ? arrayTag4 : getTag2(object), othTag = othIsArr ? arrayTag4 : getTag2(other);
        objTag = objTag == argsTag5 ? objectTag6 : objTag;
        othTag = othTag == argsTag5 ? objectTag6 : othTag;
        var objIsObj = objTag == objectTag6, othIsObj = othTag == objectTag6, isSameTag = objTag == othTag;
        if (isSameTag && isBuffer3(object)) {
          if (!isBuffer3(other)) {
            return false;
          }
          objIsArr = true;
          objIsObj = false;
        }
        if (isSameTag && !objIsObj) {
          stack || (stack = new Stack2());
          return objIsArr || isTypedArray3(object) ? equalArrays2(object, other, bitmask, customizer, equalFunc, stack) : equalByTag2(object, other, objTag, bitmask, customizer, equalFunc, stack);
        }
        if (!(bitmask & COMPARE_PARTIAL_FLAG5)) {
          var objIsWrapped = objIsObj && hasOwnProperty16.call(object, "__wrapped__"), othIsWrapped = othIsObj && hasOwnProperty16.call(other, "__wrapped__");
          if (objIsWrapped || othIsWrapped) {
            var objUnwrapped = objIsWrapped ? object.value() : object, othUnwrapped = othIsWrapped ? other.value() : other;
            stack || (stack = new Stack2());
            return equalFunc(objUnwrapped, othUnwrapped, bitmask, customizer, stack);
          }
        }
        if (!isSameTag) {
          return false;
        }
        stack || (stack = new Stack2());
        return equalObjects2(object, other, bitmask, customizer, equalFunc, stack);
      }
      function baseIsNative2(value) {
        if (!isObject4(value) || isMasked2(value)) {
          return false;
        }
        var pattern = isFunction4(value) ? reIsNative2 : reIsHostCtor2;
        return pattern.test(toSource2(value));
      }
      function baseIsTypedArray2(value) {
        return isObjectLike2(value) && isLength2(value.length) && !!typedArrayTags2[baseGetTag2(value)];
      }
      function baseKeys2(object) {
        if (!isPrototype2(object)) {
          return nativeKeys2(object);
        }
        var result = [];
        for (var key in Object(object)) {
          if (hasOwnProperty16.call(object, key) && key != "constructor") {
            result.push(key);
          }
        }
        return result;
      }
      function equalArrays2(array, other, bitmask, customizer, equalFunc, stack) {
        var isPartial = bitmask & COMPARE_PARTIAL_FLAG5, arrLength = array.length, othLength = other.length;
        if (arrLength != othLength && !(isPartial && othLength > arrLength)) {
          return false;
        }
        var stacked = stack.get(array);
        if (stacked && stack.get(other)) {
          return stacked == other;
        }
        var index = -1, result = true, seen = bitmask & COMPARE_UNORDERED_FLAG3 ? new SetCache2() : void 0;
        stack.set(array, other);
        stack.set(other, array);
        while (++index < arrLength) {
          var arrValue = array[index], othValue = other[index];
          if (customizer) {
            var compared = isPartial ? customizer(othValue, arrValue, index, other, array, stack) : customizer(arrValue, othValue, index, array, other, stack);
          }
          if (compared !== void 0) {
            if (compared) {
              continue;
            }
            result = false;
            break;
          }
          if (seen) {
            if (!arraySome2(other, function(othValue2, othIndex) {
              if (!cacheHas2(seen, othIndex) && (arrValue === othValue2 || equalFunc(arrValue, othValue2, bitmask, customizer, stack))) {
                return seen.push(othIndex);
              }
            })) {
              result = false;
              break;
            }
          } else if (!(arrValue === othValue || equalFunc(arrValue, othValue, bitmask, customizer, stack))) {
            result = false;
            break;
          }
        }
        stack["delete"](array);
        stack["delete"](other);
        return result;
      }
      function equalByTag2(object, other, tag, bitmask, customizer, equalFunc, stack) {
        switch (tag) {
          case dataViewTag6:
            if (object.byteLength != other.byteLength || object.byteOffset != other.byteOffset) {
              return false;
            }
            object = object.buffer;
            other = other.buffer;
          case arrayBufferTag5:
            if (object.byteLength != other.byteLength || !equalFunc(new Uint8Array3(object), new Uint8Array3(other))) {
              return false;
            }
            return true;
          case boolTag5:
          case dateTag5:
          case numberTag5:
            return eq2(+object, +other);
          case errorTag4:
            return object.name == other.name && object.message == other.message;
          case regexpTag5:
          case stringTag5:
            return object == other + "";
          case mapTag7:
            var convert = mapToArray2;
          case setTag7:
            var isPartial = bitmask & COMPARE_PARTIAL_FLAG5;
            convert || (convert = setToArray2);
            if (object.size != other.size && !isPartial) {
              return false;
            }
            var stacked = stack.get(object);
            if (stacked) {
              return stacked == other;
            }
            bitmask |= COMPARE_UNORDERED_FLAG3;
            stack.set(object, other);
            var result = equalArrays2(convert(object), convert(other), bitmask, customizer, equalFunc, stack);
            stack["delete"](object);
            return result;
          case symbolTag4:
            if (symbolValueOf3) {
              return symbolValueOf3.call(object) == symbolValueOf3.call(other);
            }
        }
        return false;
      }
      function equalObjects2(object, other, bitmask, customizer, equalFunc, stack) {
        var isPartial = bitmask & COMPARE_PARTIAL_FLAG5, objProps = getAllKeys2(object), objLength = objProps.length, othProps = getAllKeys2(other), othLength = othProps.length;
        if (objLength != othLength && !isPartial) {
          return false;
        }
        var index = objLength;
        while (index--) {
          var key = objProps[index];
          if (!(isPartial ? key in other : hasOwnProperty16.call(other, key))) {
            return false;
          }
        }
        var stacked = stack.get(object);
        if (stacked && stack.get(other)) {
          return stacked == other;
        }
        var result = true;
        stack.set(object, other);
        stack.set(other, object);
        var skipCtor = isPartial;
        while (++index < objLength) {
          key = objProps[index];
          var objValue = object[key], othValue = other[key];
          if (customizer) {
            var compared = isPartial ? customizer(othValue, objValue, key, other, object, stack) : customizer(objValue, othValue, key, object, other, stack);
          }
          if (!(compared === void 0 ? objValue === othValue || equalFunc(objValue, othValue, bitmask, customizer, stack) : compared)) {
            result = false;
            break;
          }
          skipCtor || (skipCtor = key == "constructor");
        }
        if (result && !skipCtor) {
          var objCtor = object.constructor, othCtor = other.constructor;
          if (objCtor != othCtor && ("constructor" in object && "constructor" in other) && !(typeof objCtor == "function" && objCtor instanceof objCtor && typeof othCtor == "function" && othCtor instanceof othCtor)) {
            result = false;
          }
        }
        stack["delete"](object);
        stack["delete"](other);
        return result;
      }
      function getAllKeys2(object) {
        return baseGetAllKeys2(object, keys2, getSymbols2);
      }
      function getMapData2(map, key) {
        var data2 = map.__data__;
        return isKeyable2(key) ? data2[typeof key == "string" ? "string" : "hash"] : data2.map;
      }
      function getNative2(object, key) {
        var value = getValue2(object, key);
        return baseIsNative2(value) ? value : void 0;
      }
      function getRawTag2(value) {
        var isOwn = hasOwnProperty16.call(value, symToStringTag3), tag = value[symToStringTag3];
        try {
          value[symToStringTag3] = void 0;
          var unmasked = true;
        } catch (e) {
        }
        var result = nativeObjectToString3.call(value);
        if (unmasked) {
          if (isOwn) {
            value[symToStringTag3] = tag;
          } else {
            delete value[symToStringTag3];
          }
        }
        return result;
      }
      var getSymbols2 = !nativeGetSymbols3 ? stubArray2 : function(object) {
        if (object == null) {
          return [];
        }
        object = Object(object);
        return arrayFilter2(nativeGetSymbols3(object), function(symbol) {
          return propertyIsEnumerable3.call(object, symbol);
        });
      };
      var getTag2 = baseGetTag2;
      if (DataView2 && getTag2(new DataView2(new ArrayBuffer(1))) != dataViewTag6 || Map3 && getTag2(new Map3()) != mapTag7 || Promise3 && getTag2(Promise3.resolve()) != promiseTag2 || Set3 && getTag2(new Set3()) != setTag7 || WeakMap3 && getTag2(new WeakMap3()) != weakMapTag4) {
        getTag2 = function(value) {
          var result = baseGetTag2(value), Ctor = result == objectTag6 ? value.constructor : void 0, ctorString = Ctor ? toSource2(Ctor) : "";
          if (ctorString) {
            switch (ctorString) {
              case dataViewCtorString2:
                return dataViewTag6;
              case mapCtorString2:
                return mapTag7;
              case promiseCtorString2:
                return promiseTag2;
              case setCtorString2:
                return setTag7;
              case weakMapCtorString2:
                return weakMapTag4;
            }
          }
          return result;
        };
      }
      function isIndex2(value, length) {
        length = length == null ? MAX_SAFE_INTEGER3 : length;
        return !!length && (typeof value == "number" || reIsUint2.test(value)) && (value > -1 && value % 1 == 0 && value < length);
      }
      function isKeyable2(value) {
        var type = typeof value;
        return type == "string" || type == "number" || type == "symbol" || type == "boolean" ? value !== "__proto__" : value === null;
      }
      function isMasked2(func) {
        return !!maskSrcKey2 && maskSrcKey2 in func;
      }
      function isPrototype2(value) {
        var Ctor = value && value.constructor, proto = typeof Ctor == "function" && Ctor.prototype || objectProto17;
        return value === proto;
      }
      function objectToString3(value) {
        return nativeObjectToString3.call(value);
      }
      function toSource2(func) {
        if (func != null) {
          try {
            return funcToString4.call(func);
          } catch (e) {
          }
          try {
            return func + "";
          } catch (e) {
          }
        }
        return "";
      }
      function eq2(value, other) {
        return value === other || value !== value && other !== other;
      }
      var isArguments2 = baseIsArguments2(/* @__PURE__ */ function() {
        return arguments;
      }()) ? baseIsArguments2 : function(value) {
        return isObjectLike2(value) && hasOwnProperty16.call(value, "callee") && !propertyIsEnumerable3.call(value, "callee");
      };
      var isArray4 = Array.isArray;
      function isArrayLike2(value) {
        return value != null && isLength2(value.length) && !isFunction4(value);
      }
      var isBuffer3 = nativeIsBuffer2 || stubFalse2;
      function isEqual3(value, other) {
        return baseIsEqual2(value, other);
      }
      function isFunction4(value) {
        if (!isObject4(value)) {
          return false;
        }
        var tag = baseGetTag2(value);
        return tag == funcTag4 || tag == genTag3 || tag == asyncTag2 || tag == proxyTag2;
      }
      function isLength2(value) {
        return typeof value == "number" && value > -1 && value % 1 == 0 && value <= MAX_SAFE_INTEGER3;
      }
      function isObject4(value) {
        var type = typeof value;
        return value != null && (type == "object" || type == "function");
      }
      function isObjectLike2(value) {
        return value != null && typeof value == "object";
      }
      var isTypedArray3 = nodeIsTypedArray2 ? baseUnary2(nodeIsTypedArray2) : baseIsTypedArray2;
      function keys2(object) {
        return isArrayLike2(object) ? arrayLikeKeys2(object) : baseKeys2(object);
      }
      function stubArray2() {
        return [];
      }
      function stubFalse2() {
        return false;
      }
      module2.exports = isEqual3;
    }
  });

  // node_modules/quill-delta/dist/AttributeMap.js
  var require_AttributeMap = __commonJS({
    "node_modules/quill-delta/dist/AttributeMap.js"(exports2) {
      "use strict";
      Object.defineProperty(exports2, "__esModule", { value: true });
      var cloneDeep2 = require_lodash();
      var isEqual3 = require_lodash2();
      var AttributeMap5;
      (function(AttributeMap6) {
        function compose(a = {}, b = {}, keepNull = false) {
          if (typeof a !== "object") {
            a = {};
          }
          if (typeof b !== "object") {
            b = {};
          }
          let attributes = cloneDeep2(b);
          if (!keepNull) {
            attributes = Object.keys(attributes).reduce((copy, key) => {
              if (attributes[key] != null) {
                copy[key] = attributes[key];
              }
              return copy;
            }, {});
          }
          for (const key in a) {
            if (a[key] !== void 0 && b[key] === void 0) {
              attributes[key] = a[key];
            }
          }
          return Object.keys(attributes).length > 0 ? attributes : void 0;
        }
        AttributeMap6.compose = compose;
        function diff(a = {}, b = {}) {
          if (typeof a !== "object") {
            a = {};
          }
          if (typeof b !== "object") {
            b = {};
          }
          const attributes = Object.keys(a).concat(Object.keys(b)).reduce((attrs, key) => {
            if (!isEqual3(a[key], b[key])) {
              attrs[key] = b[key] === void 0 ? null : b[key];
            }
            return attrs;
          }, {});
          return Object.keys(attributes).length > 0 ? attributes : void 0;
        }
        AttributeMap6.diff = diff;
        function invert(attr = {}, base = {}) {
          attr = attr || {};
          const baseInverted = Object.keys(base).reduce((memo, key) => {
            if (base[key] !== attr[key] && attr[key] !== void 0) {
              memo[key] = base[key];
            }
            return memo;
          }, {});
          return Object.keys(attr).reduce((memo, key) => {
            if (attr[key] !== base[key] && base[key] === void 0) {
              memo[key] = null;
            }
            return memo;
          }, baseInverted);
        }
        AttributeMap6.invert = invert;
        function transform(a, b, priority = false) {
          if (typeof a !== "object") {
            return b;
          }
          if (typeof b !== "object") {
            return void 0;
          }
          if (!priority) {
            return b;
          }
          const attributes = Object.keys(b).reduce((attrs, key) => {
            if (a[key] === void 0) {
              attrs[key] = b[key];
            }
            return attrs;
          }, {});
          return Object.keys(attributes).length > 0 ? attributes : void 0;
        }
        AttributeMap6.transform = transform;
      })(AttributeMap5 || (AttributeMap5 = {}));
      exports2.default = AttributeMap5;
    }
  });

  // node_modules/quill-delta/dist/Op.js
  var require_Op = __commonJS({
    "node_modules/quill-delta/dist/Op.js"(exports2) {
      "use strict";
      Object.defineProperty(exports2, "__esModule", { value: true });
      var Op4;
      (function(Op5) {
        function length(op) {
          if (typeof op.delete === "number") {
            return op.delete;
          } else if (typeof op.retain === "number") {
            return op.retain;
          } else if (typeof op.retain === "object" && op.retain !== null) {
            return 1;
          } else {
            return typeof op.insert === "string" ? op.insert.length : 1;
          }
        }
        Op5.length = length;
      })(Op4 || (Op4 = {}));
      exports2.default = Op4;
    }
  });

  // node_modules/quill-delta/dist/OpIterator.js
  var require_OpIterator = __commonJS({
    "node_modules/quill-delta/dist/OpIterator.js"(exports2) {
      "use strict";
      Object.defineProperty(exports2, "__esModule", { value: true });
      var Op_1 = require_Op();
      var Iterator = class {
        constructor(ops) {
          this.ops = ops;
          this.index = 0;
          this.offset = 0;
        }
        hasNext() {
          return this.peekLength() < Infinity;
        }
        next(length) {
          if (!length) {
            length = Infinity;
          }
          const nextOp = this.ops[this.index];
          if (nextOp) {
            const offset = this.offset;
            const opLength = Op_1.default.length(nextOp);
            if (length >= opLength - offset) {
              length = opLength - offset;
              this.index += 1;
              this.offset = 0;
            } else {
              this.offset += length;
            }
            if (typeof nextOp.delete === "number") {
              return { delete: length };
            } else {
              const retOp = {};
              if (nextOp.attributes) {
                retOp.attributes = nextOp.attributes;
              }
              if (typeof nextOp.retain === "number") {
                retOp.retain = length;
              } else if (typeof nextOp.retain === "object" && nextOp.retain !== null) {
                retOp.retain = nextOp.retain;
              } else if (typeof nextOp.insert === "string") {
                retOp.insert = nextOp.insert.substr(offset, length);
              } else {
                retOp.insert = nextOp.insert;
              }
              return retOp;
            }
          } else {
            return { retain: Infinity };
          }
        }
        peek() {
          return this.ops[this.index];
        }
        peekLength() {
          if (this.ops[this.index]) {
            return Op_1.default.length(this.ops[this.index]) - this.offset;
          } else {
            return Infinity;
          }
        }
        peekType() {
          const op = this.ops[this.index];
          if (op) {
            if (typeof op.delete === "number") {
              return "delete";
            } else if (typeof op.retain === "number" || typeof op.retain === "object" && op.retain !== null) {
              return "retain";
            } else {
              return "insert";
            }
          }
          return "retain";
        }
        rest() {
          if (!this.hasNext()) {
            return [];
          } else if (this.offset === 0) {
            return this.ops.slice(this.index);
          } else {
            const offset = this.offset;
            const index = this.index;
            const next = this.next();
            const rest = this.ops.slice(this.index);
            this.offset = offset;
            this.index = index;
            return [next].concat(rest);
          }
        }
      };
      exports2.default = Iterator;
    }
  });

  // node_modules/quill-delta/dist/Delta.js
  var require_Delta = __commonJS({
    "node_modules/quill-delta/dist/Delta.js"(exports2, module2) {
      "use strict";
      Object.defineProperty(exports2, "__esModule", { value: true });
      exports2.AttributeMap = exports2.OpIterator = exports2.Op = void 0;
      var diff = require_diff();
      var cloneDeep2 = require_lodash();
      var isEqual3 = require_lodash2();
      var AttributeMap_1 = require_AttributeMap();
      exports2.AttributeMap = AttributeMap_1.default;
      var Op_1 = require_Op();
      exports2.Op = Op_1.default;
      var OpIterator_1 = require_OpIterator();
      exports2.OpIterator = OpIterator_1.default;
      var NULL_CHARACTER = String.fromCharCode(0);
      var getEmbedTypeAndData = (a, b) => {
        if (typeof a !== "object" || a === null) {
          throw new Error(`cannot retain a ${typeof a}`);
        }
        if (typeof b !== "object" || b === null) {
          throw new Error(`cannot retain a ${typeof b}`);
        }
        const embedType = Object.keys(a)[0];
        if (!embedType || embedType !== Object.keys(b)[0]) {
          throw new Error(`embed types not matched: ${embedType} != ${Object.keys(b)[0]}`);
        }
        return [embedType, a[embedType], b[embedType]];
      };
      var Delta13 = class _Delta {
        constructor(ops) {
          if (Array.isArray(ops)) {
            this.ops = ops;
          } else if (ops != null && Array.isArray(ops.ops)) {
            this.ops = ops.ops;
          } else {
            this.ops = [];
          }
        }
        static registerEmbed(embedType, handler4) {
          this.handlers[embedType] = handler4;
        }
        static unregisterEmbed(embedType) {
          delete this.handlers[embedType];
        }
        static getHandler(embedType) {
          const handler4 = this.handlers[embedType];
          if (!handler4) {
            throw new Error(`no handlers for embed type "${embedType}"`);
          }
          return handler4;
        }
        insert(arg, attributes) {
          const newOp = {};
          if (typeof arg === "string" && arg.length === 0) {
            return this;
          }
          newOp.insert = arg;
          if (attributes != null && typeof attributes === "object" && Object.keys(attributes).length > 0) {
            newOp.attributes = attributes;
          }
          return this.push(newOp);
        }
        delete(length) {
          if (length <= 0) {
            return this;
          }
          return this.push({ delete: length });
        }
        retain(length, attributes) {
          if (typeof length === "number" && length <= 0) {
            return this;
          }
          const newOp = { retain: length };
          if (attributes != null && typeof attributes === "object" && Object.keys(attributes).length > 0) {
            newOp.attributes = attributes;
          }
          return this.push(newOp);
        }
        push(newOp) {
          let index = this.ops.length;
          let lastOp = this.ops[index - 1];
          newOp = cloneDeep2(newOp);
          if (typeof lastOp === "object") {
            if (typeof newOp.delete === "number" && typeof lastOp.delete === "number") {
              this.ops[index - 1] = { delete: lastOp.delete + newOp.delete };
              return this;
            }
            if (typeof lastOp.delete === "number" && newOp.insert != null) {
              index -= 1;
              lastOp = this.ops[index - 1];
              if (typeof lastOp !== "object") {
                this.ops.unshift(newOp);
                return this;
              }
            }
            if (isEqual3(newOp.attributes, lastOp.attributes)) {
              if (typeof newOp.insert === "string" && typeof lastOp.insert === "string") {
                this.ops[index - 1] = { insert: lastOp.insert + newOp.insert };
                if (typeof newOp.attributes === "object") {
                  this.ops[index - 1].attributes = newOp.attributes;
                }
                return this;
              } else if (typeof newOp.retain === "number" && typeof lastOp.retain === "number") {
                this.ops[index - 1] = { retain: lastOp.retain + newOp.retain };
                if (typeof newOp.attributes === "object") {
                  this.ops[index - 1].attributes = newOp.attributes;
                }
                return this;
              }
            }
          }
          if (index === this.ops.length) {
            this.ops.push(newOp);
          } else {
            this.ops.splice(index, 0, newOp);
          }
          return this;
        }
        chop() {
          const lastOp = this.ops[this.ops.length - 1];
          if (lastOp && typeof lastOp.retain === "number" && !lastOp.attributes) {
            this.ops.pop();
          }
          return this;
        }
        filter(predicate) {
          return this.ops.filter(predicate);
        }
        forEach(predicate) {
          this.ops.forEach(predicate);
        }
        map(predicate) {
          return this.ops.map(predicate);
        }
        partition(predicate) {
          const passed = [];
          const failed = [];
          this.forEach((op) => {
            const target = predicate(op) ? passed : failed;
            target.push(op);
          });
          return [passed, failed];
        }
        reduce(predicate, initialValue) {
          return this.ops.reduce(predicate, initialValue);
        }
        changeLength() {
          return this.reduce((length, elem) => {
            if (elem.insert) {
              return length + Op_1.default.length(elem);
            } else if (elem.delete) {
              return length - elem.delete;
            }
            return length;
          }, 0);
        }
        length() {
          return this.reduce((length, elem) => {
            return length + Op_1.default.length(elem);
          }, 0);
        }
        slice(start2 = 0, end = Infinity) {
          const ops = [];
          const iter = new OpIterator_1.default(this.ops);
          let index = 0;
          while (index < end && iter.hasNext()) {
            let nextOp;
            if (index < start2) {
              nextOp = iter.next(start2 - index);
            } else {
              nextOp = iter.next(end - index);
              ops.push(nextOp);
            }
            index += Op_1.default.length(nextOp);
          }
          return new _Delta(ops);
        }
        compose(other) {
          const thisIter = new OpIterator_1.default(this.ops);
          const otherIter = new OpIterator_1.default(other.ops);
          const ops = [];
          const firstOther = otherIter.peek();
          if (firstOther != null && typeof firstOther.retain === "number" && firstOther.attributes == null) {
            let firstLeft = firstOther.retain;
            while (thisIter.peekType() === "insert" && thisIter.peekLength() <= firstLeft) {
              firstLeft -= thisIter.peekLength();
              ops.push(thisIter.next());
            }
            if (firstOther.retain - firstLeft > 0) {
              otherIter.next(firstOther.retain - firstLeft);
            }
          }
          const delta = new _Delta(ops);
          while (thisIter.hasNext() || otherIter.hasNext()) {
            if (otherIter.peekType() === "insert") {
              delta.push(otherIter.next());
            } else if (thisIter.peekType() === "delete") {
              delta.push(thisIter.next());
            } else {
              const length = Math.min(thisIter.peekLength(), otherIter.peekLength());
              const thisOp = thisIter.next(length);
              const otherOp = otherIter.next(length);
              if (otherOp.retain) {
                const newOp = {};
                if (typeof thisOp.retain === "number") {
                  newOp.retain = typeof otherOp.retain === "number" ? length : otherOp.retain;
                } else {
                  if (typeof otherOp.retain === "number") {
                    if (thisOp.retain == null) {
                      newOp.insert = thisOp.insert;
                    } else {
                      newOp.retain = thisOp.retain;
                    }
                  } else {
                    const action = thisOp.retain == null ? "insert" : "retain";
                    const [embedType, thisData, otherData] = getEmbedTypeAndData(thisOp[action], otherOp.retain);
                    const handler4 = _Delta.getHandler(embedType);
                    newOp[action] = {
                      [embedType]: handler4.compose(thisData, otherData, action === "retain")
                    };
                  }
                }
                const attributes = AttributeMap_1.default.compose(thisOp.attributes, otherOp.attributes, typeof thisOp.retain === "number");
                if (attributes) {
                  newOp.attributes = attributes;
                }
                delta.push(newOp);
                if (!otherIter.hasNext() && isEqual3(delta.ops[delta.ops.length - 1], newOp)) {
                  const rest = new _Delta(thisIter.rest());
                  return delta.concat(rest).chop();
                }
              } else if (typeof otherOp.delete === "number" && (typeof thisOp.retain === "number" || typeof thisOp.retain === "object" && thisOp.retain !== null)) {
                delta.push(otherOp);
              }
            }
          }
          return delta.chop();
        }
        concat(other) {
          const delta = new _Delta(this.ops.slice());
          if (other.ops.length > 0) {
            delta.push(other.ops[0]);
            delta.ops = delta.ops.concat(other.ops.slice(1));
          }
          return delta;
        }
        diff(other, cursor) {
          if (this.ops === other.ops) {
            return new _Delta();
          }
          const strings = [this, other].map((delta) => {
            return delta.map((op) => {
              if (op.insert != null) {
                return typeof op.insert === "string" ? op.insert : NULL_CHARACTER;
              }
              const prep = delta === other ? "on" : "with";
              throw new Error("diff() called " + prep + " non-document");
            }).join("");
          });
          const retDelta = new _Delta();
          const diffResult = diff(strings[0], strings[1], cursor, true);
          const thisIter = new OpIterator_1.default(this.ops);
          const otherIter = new OpIterator_1.default(other.ops);
          diffResult.forEach((component) => {
            let length = component[1].length;
            while (length > 0) {
              let opLength = 0;
              switch (component[0]) {
                case diff.INSERT:
                  opLength = Math.min(otherIter.peekLength(), length);
                  retDelta.push(otherIter.next(opLength));
                  break;
                case diff.DELETE:
                  opLength = Math.min(length, thisIter.peekLength());
                  thisIter.next(opLength);
                  retDelta.delete(opLength);
                  break;
                case diff.EQUAL:
                  opLength = Math.min(thisIter.peekLength(), otherIter.peekLength(), length);
                  const thisOp = thisIter.next(opLength);
                  const otherOp = otherIter.next(opLength);
                  if (isEqual3(thisOp.insert, otherOp.insert)) {
                    retDelta.retain(opLength, AttributeMap_1.default.diff(thisOp.attributes, otherOp.attributes));
                  } else {
                    retDelta.push(otherOp).delete(opLength);
                  }
                  break;
              }
              length -= opLength;
            }
          });
          return retDelta.chop();
        }
        eachLine(predicate, newline = "\n") {
          const iter = new OpIterator_1.default(this.ops);
          let line = new _Delta();
          let i = 0;
          while (iter.hasNext()) {
            if (iter.peekType() !== "insert") {
              return;
            }
            const thisOp = iter.peek();
            const start2 = Op_1.default.length(thisOp) - iter.peekLength();
            const index = typeof thisOp.insert === "string" ? thisOp.insert.indexOf(newline, start2) - start2 : -1;
            if (index < 0) {
              line.push(iter.next());
            } else if (index > 0) {
              line.push(iter.next(index));
            } else {
              if (predicate(line, iter.next(1).attributes || {}, i) === false) {
                return;
              }
              i += 1;
              line = new _Delta();
            }
          }
          if (line.length() > 0) {
            predicate(line, {}, i);
          }
        }
        invert(base) {
          const inverted = new _Delta();
          this.reduce((baseIndex, op) => {
            if (op.insert) {
              inverted.delete(Op_1.default.length(op));
            } else if (typeof op.retain === "number" && op.attributes == null) {
              inverted.retain(op.retain);
              return baseIndex + op.retain;
            } else if (op.delete || typeof op.retain === "number") {
              const length = op.delete || op.retain;
              const slice = base.slice(baseIndex, baseIndex + length);
              slice.forEach((baseOp) => {
                if (op.delete) {
                  inverted.push(baseOp);
                } else if (op.retain && op.attributes) {
                  inverted.retain(Op_1.default.length(baseOp), AttributeMap_1.default.invert(op.attributes, baseOp.attributes));
                }
              });
              return baseIndex + length;
            } else if (typeof op.retain === "object" && op.retain !== null) {
              const slice = base.slice(baseIndex, baseIndex + 1);
              const baseOp = new OpIterator_1.default(slice.ops).next();
              const [embedType, opData, baseOpData] = getEmbedTypeAndData(op.retain, baseOp.insert);
              const handler4 = _Delta.getHandler(embedType);
              inverted.retain({ [embedType]: handler4.invert(opData, baseOpData) }, AttributeMap_1.default.invert(op.attributes, baseOp.attributes));
              return baseIndex + 1;
            }
            return baseIndex;
          }, 0);
          return inverted.chop();
        }
        transform(arg, priority = false) {
          priority = !!priority;
          if (typeof arg === "number") {
            return this.transformPosition(arg, priority);
          }
          const other = arg;
          const thisIter = new OpIterator_1.default(this.ops);
          const otherIter = new OpIterator_1.default(other.ops);
          const delta = new _Delta();
          while (thisIter.hasNext() || otherIter.hasNext()) {
            if (thisIter.peekType() === "insert" && (priority || otherIter.peekType() !== "insert")) {
              delta.retain(Op_1.default.length(thisIter.next()));
            } else if (otherIter.peekType() === "insert") {
              delta.push(otherIter.next());
            } else {
              const length = Math.min(thisIter.peekLength(), otherIter.peekLength());
              const thisOp = thisIter.next(length);
              const otherOp = otherIter.next(length);
              if (thisOp.delete) {
                continue;
              } else if (otherOp.delete) {
                delta.push(otherOp);
              } else {
                const thisData = thisOp.retain;
                const otherData = otherOp.retain;
                let transformedData = typeof otherData === "object" && otherData !== null ? otherData : length;
                if (typeof thisData === "object" && thisData !== null && typeof otherData === "object" && otherData !== null) {
                  const embedType = Object.keys(thisData)[0];
                  if (embedType === Object.keys(otherData)[0]) {
                    const handler4 = _Delta.getHandler(embedType);
                    if (handler4) {
                      transformedData = {
                        [embedType]: handler4.transform(thisData[embedType], otherData[embedType], priority)
                      };
                    }
                  }
                }
                delta.retain(transformedData, AttributeMap_1.default.transform(thisOp.attributes, otherOp.attributes, priority));
              }
            }
          }
          return delta.chop();
        }
        transformPosition(index, priority = false) {
          priority = !!priority;
          const thisIter = new OpIterator_1.default(this.ops);
          let offset = 0;
          while (thisIter.hasNext() && offset <= index) {
            const length = thisIter.peekLength();
            const nextType = thisIter.peekType();
            thisIter.next();
            if (nextType === "delete") {
              index -= Math.min(length, index - offset);
              continue;
            } else if (nextType === "insert" && (offset < index || !priority)) {
              index += length;
            }
            offset += length;
          }
          return index;
        }
      };
      Delta13.Op = Op_1.default;
      Delta13.OpIterator = OpIterator_1.default;
      Delta13.AttributeMap = AttributeMap_1.default;
      Delta13.handlers = {};
      exports2.default = Delta13;
      if (typeof module2 === "object") {
        module2.exports = Delta13;
        module2.exports.default = Delta13;
      }
    }
  });

  // node_modules/quill/blots/break.js
  var Break, break_default;
  var init_break = __esm({
    "node_modules/quill/blots/break.js"() {
      init_parchment();
      Break = class extends EmbedBlot$1 {
        static value() {
          return void 0;
        }
        optimize() {
          if (this.prev || this.next) {
            this.remove();
          }
        }
        length() {
          return 0;
        }
        value() {
          return "";
        }
      };
      Break.blotName = "break";
      Break.tagName = "BR";
      break_default = Break;
    }
  });

  // node_modules/quill/blots/text.js
  function escapeText(text) {
    return text.replace(/[&<>"']/g, (s) => entityMap[s]);
  }
  var Text2, entityMap;
  var init_text = __esm({
    "node_modules/quill/blots/text.js"() {
      init_parchment();
      Text2 = class extends TextBlot$1 {
      };
      entityMap = {
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
      };
    }
  });

  // node_modules/quill/blots/inline.js
  var Inline, inline_default;
  var init_inline = __esm({
    "node_modules/quill/blots/inline.js"() {
      init_parchment();
      init_break();
      init_text();
      Inline = class _Inline extends InlineBlot$1 {
        static allowedChildren = [_Inline, break_default, EmbedBlot$1, Text2];
        // Lower index means deeper in the DOM tree, since not found (-1) is for embeds
        static order = [
          "cursor",
          "inline",
          // Must be lower
          "link",
          // Chrome wants <a> to be lower
          "underline",
          "strike",
          "italic",
          "bold",
          "script",
          "code"
          // Must be higher
        ];
        static compare(self2, other) {
          const selfIndex = _Inline.order.indexOf(self2);
          const otherIndex = _Inline.order.indexOf(other);
          if (selfIndex >= 0 || otherIndex >= 0) {
            return selfIndex - otherIndex;
          }
          if (self2 === other) {
            return 0;
          }
          if (self2 < other) {
            return -1;
          }
          return 1;
        }
        formatAt(index, length, name, value) {
          if (_Inline.compare(this.statics.blotName, name) < 0 && this.scroll.query(name, Scope.BLOT)) {
            const blot = this.isolate(index, length);
            if (value) {
              blot.wrap(name, value);
            }
          } else {
            super.formatAt(index, length, name, value);
          }
        }
        optimize(context) {
          super.optimize(context);
          if (this.parent instanceof _Inline && _Inline.compare(this.statics.blotName, this.parent.statics.blotName) > 0) {
            const parent = this.parent.isolate(this.offset(), this.length());
            this.moveChildren(parent);
            parent.wrap(this);
          }
        }
      };
      inline_default = Inline;
    }
  });

  // node_modules/quill/blots/block.js
  function blockDelta(blot) {
    let filter2 = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : true;
    return blot.descendants(LeafBlot$1).reduce((delta, leaf) => {
      if (leaf.length() === 0) {
        return delta;
      }
      return delta.insert(leaf.value(), bubbleFormats(leaf, {}, filter2));
    }, new import_quill_delta.default()).insert("\n", bubbleFormats(blot));
  }
  function bubbleFormats(blot) {
    let formats = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : {};
    let filter2 = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : true;
    if (blot == null) return formats;
    if ("formats" in blot && typeof blot.formats === "function") {
      formats = {
        ...formats,
        ...blot.formats()
      };
      if (filter2) {
        delete formats["code-token"];
      }
    }
    if (blot.parent == null || blot.parent.statics.blotName === "scroll" || blot.parent.statics.scope !== blot.statics.scope) {
      return formats;
    }
    return bubbleFormats(blot.parent, formats, filter2);
  }
  var import_quill_delta, NEWLINE_LENGTH, Block, BlockEmbed;
  var init_block = __esm({
    "node_modules/quill/blots/block.js"() {
      init_parchment();
      import_quill_delta = __toESM(require_Delta(), 1);
      init_break();
      init_inline();
      init_text();
      NEWLINE_LENGTH = 1;
      Block = class extends BlockBlot$1 {
        cache = {};
        delta() {
          if (this.cache.delta == null) {
            this.cache.delta = blockDelta(this);
          }
          return this.cache.delta;
        }
        deleteAt(index, length) {
          super.deleteAt(index, length);
          this.cache = {};
        }
        formatAt(index, length, name, value) {
          if (length <= 0) return;
          if (this.scroll.query(name, Scope.BLOCK)) {
            if (index + length === this.length()) {
              this.format(name, value);
            }
          } else {
            super.formatAt(index, Math.min(length, this.length() - index - 1), name, value);
          }
          this.cache = {};
        }
        insertAt(index, value, def) {
          if (def != null) {
            super.insertAt(index, value, def);
            this.cache = {};
            return;
          }
          if (value.length === 0) return;
          const lines = value.split("\n");
          const text = lines.shift();
          if (text.length > 0) {
            if (index < this.length() - 1 || this.children.tail == null) {
              super.insertAt(Math.min(index, this.length() - 1), text);
            } else {
              this.children.tail.insertAt(this.children.tail.length(), text);
            }
            this.cache = {};
          }
          let block = this;
          lines.reduce((lineIndex, line) => {
            block = block.split(lineIndex, true);
            block.insertAt(0, line);
            return line.length;
          }, index + text.length);
        }
        insertBefore(blot, ref) {
          const {
            head
          } = this.children;
          super.insertBefore(blot, ref);
          if (head instanceof break_default) {
            head.remove();
          }
          this.cache = {};
        }
        length() {
          if (this.cache.length == null) {
            this.cache.length = super.length() + NEWLINE_LENGTH;
          }
          return this.cache.length;
        }
        moveChildren(target, ref) {
          super.moveChildren(target, ref);
          this.cache = {};
        }
        optimize(context) {
          super.optimize(context);
          this.cache = {};
        }
        path(index) {
          return super.path(index, true);
        }
        removeChild(child) {
          super.removeChild(child);
          this.cache = {};
        }
        split(index) {
          let force = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : false;
          if (force && (index === 0 || index >= this.length() - NEWLINE_LENGTH)) {
            const clone2 = this.clone();
            if (index === 0) {
              this.parent.insertBefore(clone2, this);
              return this;
            }
            this.parent.insertBefore(clone2, this.next);
            return clone2;
          }
          const next = super.split(index, force);
          this.cache = {};
          return next;
        }
      };
      Block.blotName = "block";
      Block.tagName = "P";
      Block.defaultChild = break_default;
      Block.allowedChildren = [break_default, inline_default, EmbedBlot$1, Text2];
      BlockEmbed = class extends EmbedBlot$1 {
        attach() {
          super.attach();
          this.attributes = new AttributorStore$1(this.domNode);
        }
        delta() {
          return new import_quill_delta.default().insert(this.value(), {
            ...this.formats(),
            ...this.attributes.values()
          });
        }
        format(name, value) {
          const attribute = this.scroll.query(name, Scope.BLOCK_ATTRIBUTE);
          if (attribute != null) {
            this.attributes.attribute(attribute, value);
          }
        }
        formatAt(index, length, name, value) {
          this.format(name, value);
        }
        insertAt(index, value, def) {
          if (def != null) {
            super.insertAt(index, value, def);
            return;
          }
          const lines = value.split("\n");
          const text = lines.pop();
          const blocks = lines.map((line) => {
            const block = this.scroll.create(Block.blotName);
            block.insertAt(0, line);
            return block;
          });
          const ref = this.split(index);
          blocks.forEach((block) => {
            this.parent.insertBefore(block, ref);
          });
          if (text) {
            this.parent.insertBefore(this.scroll.create("text", text), ref);
          }
        }
      };
      BlockEmbed.scope = Scope.BLOCK_BLOT;
    }
  });

  // node_modules/quill/blots/cursor.js
  var Cursor, cursor_default;
  var init_cursor = __esm({
    "node_modules/quill/blots/cursor.js"() {
      init_parchment();
      init_text();
      Cursor = class _Cursor extends EmbedBlot$1 {
        static blotName = "cursor";
        static className = "ql-cursor";
        static tagName = "span";
        static CONTENTS = "\uFEFF";
        // Zero width no break space
        static value() {
          return void 0;
        }
        constructor(scroll, domNode, selection) {
          super(scroll, domNode);
          this.selection = selection;
          this.textNode = document.createTextNode(_Cursor.CONTENTS);
          this.domNode.appendChild(this.textNode);
          this.savedLength = 0;
        }
        detach() {
          if (this.parent != null) this.parent.removeChild(this);
        }
        format(name, value) {
          if (this.savedLength !== 0) {
            super.format(name, value);
            return;
          }
          let target = this;
          let index = 0;
          while (target != null && target.statics.scope !== Scope.BLOCK_BLOT) {
            index += target.offset(target.parent);
            target = target.parent;
          }
          if (target != null) {
            this.savedLength = _Cursor.CONTENTS.length;
            target.optimize();
            target.formatAt(index, _Cursor.CONTENTS.length, name, value);
            this.savedLength = 0;
          }
        }
        index(node, offset) {
          if (node === this.textNode) return 0;
          return super.index(node, offset);
        }
        length() {
          return this.savedLength;
        }
        position() {
          return [this.textNode, this.textNode.data.length];
        }
        remove() {
          super.remove();
          this.parent = null;
        }
        restore() {
          if (this.selection.composing || this.parent == null) return null;
          const range = this.selection.getNativeRange();
          while (this.domNode.lastChild != null && this.domNode.lastChild !== this.textNode) {
            this.domNode.parentNode.insertBefore(this.domNode.lastChild, this.domNode);
          }
          const prevTextBlot = this.prev instanceof Text2 ? this.prev : null;
          const prevTextLength = prevTextBlot ? prevTextBlot.length() : 0;
          const nextTextBlot = this.next instanceof Text2 ? this.next : null;
          const nextText = nextTextBlot ? nextTextBlot.text : "";
          const {
            textNode
          } = this;
          const newText = textNode.data.split(_Cursor.CONTENTS).join("");
          textNode.data = _Cursor.CONTENTS;
          let mergedTextBlot;
          if (prevTextBlot) {
            mergedTextBlot = prevTextBlot;
            if (newText || nextTextBlot) {
              prevTextBlot.insertAt(prevTextBlot.length(), newText + nextText);
              if (nextTextBlot) {
                nextTextBlot.remove();
              }
            }
          } else if (nextTextBlot) {
            mergedTextBlot = nextTextBlot;
            nextTextBlot.insertAt(0, newText);
          } else {
            const newTextNode = document.createTextNode(newText);
            mergedTextBlot = this.scroll.create(newTextNode);
            this.parent.insertBefore(mergedTextBlot, this);
          }
          this.remove();
          if (range) {
            const remapOffset = (node, offset) => {
              if (prevTextBlot && node === prevTextBlot.domNode) {
                return offset;
              }
              if (node === textNode) {
                return prevTextLength + offset - 1;
              }
              if (nextTextBlot && node === nextTextBlot.domNode) {
                return prevTextLength + newText.length + offset;
              }
              return null;
            };
            const start2 = remapOffset(range.start.node, range.start.offset);
            const end = remapOffset(range.end.node, range.end.offset);
            if (start2 !== null && end !== null) {
              return {
                startNode: mergedTextBlot.domNode,
                startOffset: start2,
                endNode: mergedTextBlot.domNode,
                endOffset: end
              };
            }
          }
          return null;
        }
        update(mutations, context) {
          if (mutations.some((mutation) => {
            return mutation.type === "characterData" && mutation.target === this.textNode;
          })) {
            const range = this.restore();
            if (range) context.range = range;
          }
        }
        // Avoid .ql-cursor being a descendant of `<a/>`.
        // The reason is Safari pushes down `<a/>` on text insertion.
        // That will cause DOM nodes not sync with the model.
        //
        // For example ({I} is the caret), given the markup:
        //    <a><span class="ql-cursor">\uFEFF{I}</span></a>
        // When typing a char "x", `<a/>` will be pushed down inside the `<span>` first:
        //    <span class="ql-cursor"><a>\uFEFF{I}</a></span>
        // And then "x" will be inserted after `<a/>`:
        //    <span class="ql-cursor"><a>\uFEFF</a>d{I}</span>
        optimize(context) {
          super.optimize(context);
          let {
            parent
          } = this;
          while (parent) {
            if (parent.domNode.tagName === "A") {
              this.savedLength = _Cursor.CONTENTS.length;
              parent.isolate(this.offset(parent), this.length()).unwrap();
              this.savedLength = 0;
              break;
            }
            parent = parent.parent;
          }
        }
        value() {
          return "";
        }
      };
      cursor_default = Cursor;
    }
  });

  // node_modules/eventemitter3/index.js
  var require_eventemitter3 = __commonJS({
    "node_modules/eventemitter3/index.js"(exports2, module2) {
      "use strict";
      var has2 = Object.prototype.hasOwnProperty;
      var prefix2 = "~";
      function Events() {
      }
      if (Object.create) {
        Events.prototype = /* @__PURE__ */ Object.create(null);
        if (!new Events().__proto__) prefix2 = false;
      }
      function EE(fn, context, once2) {
        this.fn = fn;
        this.context = context;
        this.once = once2 || false;
      }
      function addListener(emitter, event, fn, context, once2) {
        if (typeof fn !== "function") {
          throw new TypeError("The listener must be a function");
        }
        var listener = new EE(fn, context || emitter, once2), evt = prefix2 ? prefix2 + event : event;
        if (!emitter._events[evt]) emitter._events[evt] = listener, emitter._eventsCount++;
        else if (!emitter._events[evt].fn) emitter._events[evt].push(listener);
        else emitter._events[evt] = [emitter._events[evt], listener];
        return emitter;
      }
      function clearEvent(emitter, evt) {
        if (--emitter._eventsCount === 0) emitter._events = new Events();
        else delete emitter._events[evt];
      }
      function EventEmitter2() {
        this._events = new Events();
        this._eventsCount = 0;
      }
      EventEmitter2.prototype.eventNames = function eventNames() {
        var names = [], events, name;
        if (this._eventsCount === 0) return names;
        for (name in events = this._events) {
          if (has2.call(events, name)) names.push(prefix2 ? name.slice(1) : name);
        }
        if (Object.getOwnPropertySymbols) {
          return names.concat(Object.getOwnPropertySymbols(events));
        }
        return names;
      };
      EventEmitter2.prototype.listeners = function listeners(event) {
        var evt = prefix2 ? prefix2 + event : event, handlers = this._events[evt];
        if (!handlers) return [];
        if (handlers.fn) return [handlers.fn];
        for (var i = 0, l = handlers.length, ee = new Array(l); i < l; i++) {
          ee[i] = handlers[i].fn;
        }
        return ee;
      };
      EventEmitter2.prototype.listenerCount = function listenerCount(event) {
        var evt = prefix2 ? prefix2 + event : event, listeners = this._events[evt];
        if (!listeners) return 0;
        if (listeners.fn) return 1;
        return listeners.length;
      };
      EventEmitter2.prototype.emit = function emit(event, a1, a2, a3, a4, a5) {
        var evt = prefix2 ? prefix2 + event : event;
        if (!this._events[evt]) return false;
        var listeners = this._events[evt], len = arguments.length, args, i;
        if (listeners.fn) {
          if (listeners.once) this.removeListener(event, listeners.fn, void 0, true);
          switch (len) {
            case 1:
              return listeners.fn.call(listeners.context), true;
            case 2:
              return listeners.fn.call(listeners.context, a1), true;
            case 3:
              return listeners.fn.call(listeners.context, a1, a2), true;
            case 4:
              return listeners.fn.call(listeners.context, a1, a2, a3), true;
            case 5:
              return listeners.fn.call(listeners.context, a1, a2, a3, a4), true;
            case 6:
              return listeners.fn.call(listeners.context, a1, a2, a3, a4, a5), true;
          }
          for (i = 1, args = new Array(len - 1); i < len; i++) {
            args[i - 1] = arguments[i];
          }
          listeners.fn.apply(listeners.context, args);
        } else {
          var length = listeners.length, j;
          for (i = 0; i < length; i++) {
            if (listeners[i].once) this.removeListener(event, listeners[i].fn, void 0, true);
            switch (len) {
              case 1:
                listeners[i].fn.call(listeners[i].context);
                break;
              case 2:
                listeners[i].fn.call(listeners[i].context, a1);
                break;
              case 3:
                listeners[i].fn.call(listeners[i].context, a1, a2);
                break;
              case 4:
                listeners[i].fn.call(listeners[i].context, a1, a2, a3);
                break;
              default:
                if (!args) for (j = 1, args = new Array(len - 1); j < len; j++) {
                  args[j - 1] = arguments[j];
                }
                listeners[i].fn.apply(listeners[i].context, args);
            }
          }
        }
        return true;
      };
      EventEmitter2.prototype.on = function on2(event, fn, context) {
        return addListener(this, event, fn, context, false);
      };
      EventEmitter2.prototype.once = function once2(event, fn, context) {
        return addListener(this, event, fn, context, true);
      };
      EventEmitter2.prototype.removeListener = function removeListener(event, fn, context, once2) {
        var evt = prefix2 ? prefix2 + event : event;
        if (!this._events[evt]) return this;
        if (!fn) {
          clearEvent(this, evt);
          return this;
        }
        var listeners = this._events[evt];
        if (listeners.fn) {
          if (listeners.fn === fn && (!once2 || listeners.once) && (!context || listeners.context === context)) {
            clearEvent(this, evt);
          }
        } else {
          for (var i = 0, events = [], length = listeners.length; i < length; i++) {
            if (listeners[i].fn !== fn || once2 && !listeners[i].once || context && listeners[i].context !== context) {
              events.push(listeners[i]);
            }
          }
          if (events.length) this._events[evt] = events.length === 1 ? events[0] : events;
          else clearEvent(this, evt);
        }
        return this;
      };
      EventEmitter2.prototype.removeAllListeners = function removeAllListeners(event) {
        var evt;
        if (event) {
          evt = prefix2 ? prefix2 + event : event;
          if (this._events[evt]) clearEvent(this, evt);
        } else {
          this._events = new Events();
          this._eventsCount = 0;
        }
        return this;
      };
      EventEmitter2.prototype.off = EventEmitter2.prototype.removeListener;
      EventEmitter2.prototype.addListener = EventEmitter2.prototype.on;
      EventEmitter2.prefixed = prefix2;
      EventEmitter2.EventEmitter = EventEmitter2;
      if ("undefined" !== typeof module2) {
        module2.exports = EventEmitter2;
      }
    }
  });

  // node_modules/eventemitter3/index.mjs
  var import_index;
  var init_eventemitter3 = __esm({
    "node_modules/eventemitter3/index.mjs"() {
      import_index = __toESM(require_eventemitter3(), 1);
    }
  });

  // node_modules/quill/core/instances.js
  var instances_default;
  var init_instances = __esm({
    "node_modules/quill/core/instances.js"() {
      instances_default = /* @__PURE__ */ new WeakMap();
    }
  });

  // node_modules/quill/core/logger.js
  function debug(method) {
    if (level) {
      if (levels.indexOf(method) <= levels.indexOf(level)) {
        for (var _len = arguments.length, args = new Array(_len > 1 ? _len - 1 : 0), _key = 1; _key < _len; _key++) {
          args[_key - 1] = arguments[_key];
        }
        console[method](...args);
      }
    }
  }
  function namespace(ns) {
    return levels.reduce((logger, method) => {
      logger[method] = debug.bind(console, method, ns);
      return logger;
    }, {});
  }
  var levels, level, logger_default;
  var init_logger = __esm({
    "node_modules/quill/core/logger.js"() {
      levels = ["error", "warn", "log", "info"];
      level = "warn";
      namespace.level = (newLevel) => {
        level = newLevel;
      };
      debug.level = namespace.level;
      logger_default = namespace;
    }
  });

  // node_modules/quill/core/emitter.js
  var debug2, EVENTS, Emitter, emitter_default;
  var init_emitter = __esm({
    "node_modules/quill/core/emitter.js"() {
      init_eventemitter3();
      init_instances();
      init_logger();
      debug2 = logger_default("quill:events");
      EVENTS = ["selectionchange", "mousedown", "mouseup", "click"];
      EVENTS.forEach((eventName) => {
        document.addEventListener(eventName, function() {
          for (var _len = arguments.length, args = new Array(_len), _key = 0; _key < _len; _key++) {
            args[_key] = arguments[_key];
          }
          Array.from(document.querySelectorAll(".ql-container")).forEach((node) => {
            const quill = instances_default.get(node);
            if (quill && quill.emitter) {
              quill.emitter.handleDOM(...args);
            }
          });
        });
      });
      Emitter = class extends import_index.default {
        static events = {
          EDITOR_CHANGE: "editor-change",
          SCROLL_BEFORE_UPDATE: "scroll-before-update",
          SCROLL_BLOT_MOUNT: "scroll-blot-mount",
          SCROLL_BLOT_UNMOUNT: "scroll-blot-unmount",
          SCROLL_OPTIMIZE: "scroll-optimize",
          SCROLL_UPDATE: "scroll-update",
          SCROLL_EMBED_UPDATE: "scroll-embed-update",
          SELECTION_CHANGE: "selection-change",
          TEXT_CHANGE: "text-change",
          COMPOSITION_BEFORE_START: "composition-before-start",
          COMPOSITION_START: "composition-start",
          COMPOSITION_BEFORE_END: "composition-before-end",
          COMPOSITION_END: "composition-end"
        };
        static sources = {
          API: "api",
          SILENT: "silent",
          USER: "user"
        };
        constructor() {
          super();
          this.domListeners = {};
          this.on("error", debug2.error);
        }
        emit() {
          for (var _len2 = arguments.length, args = new Array(_len2), _key2 = 0; _key2 < _len2; _key2++) {
            args[_key2] = arguments[_key2];
          }
          debug2.log.call(debug2, ...args);
          return super.emit(...args);
        }
        handleDOM(event) {
          for (var _len3 = arguments.length, args = new Array(_len3 > 1 ? _len3 - 1 : 0), _key3 = 1; _key3 < _len3; _key3++) {
            args[_key3 - 1] = arguments[_key3];
          }
          (this.domListeners[event.type] || []).forEach((_ref) => {
            let {
              node,
              handler: handler4
            } = _ref;
            if (event.target === node || node.contains(event.target)) {
              handler4(event, ...args);
            }
          });
        }
        listenDOM(eventName, node, handler4) {
          if (!this.domListeners[eventName]) {
            this.domListeners[eventName] = [];
          }
          this.domListeners[eventName].push({
            node,
            handler: handler4
          });
        }
      };
      emitter_default = Emitter;
    }
  });

  // node_modules/quill/core/selection.js
  function contains(parent, descendant) {
    try {
      descendant.parentNode;
    } catch (e) {
      return false;
    }
    return parent.contains(descendant);
  }
  var debug3, Range, Selection, selection_default;
  var init_selection = __esm({
    "node_modules/quill/core/selection.js"() {
      init_parchment();
      init_lodash();
      init_emitter();
      init_logger();
      debug3 = logger_default("quill:selection");
      Range = class {
        constructor(index) {
          let length = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : 0;
          this.index = index;
          this.length = length;
        }
      };
      Selection = class {
        constructor(scroll, emitter) {
          this.emitter = emitter;
          this.scroll = scroll;
          this.composing = false;
          this.mouseDown = false;
          this.root = this.scroll.domNode;
          this.cursor = this.scroll.create("cursor", this);
          this.savedRange = new Range(0, 0);
          this.lastRange = this.savedRange;
          this.lastNative = null;
          this.handleComposition();
          this.handleDragging();
          this.emitter.listenDOM("selectionchange", document, () => {
            if (!this.mouseDown && !this.composing) {
              setTimeout(this.update.bind(this, emitter_default.sources.USER), 1);
            }
          });
          this.emitter.on(emitter_default.events.SCROLL_BEFORE_UPDATE, () => {
            if (!this.hasFocus()) return;
            const native = this.getNativeRange();
            if (native == null) return;
            if (native.start.node === this.cursor.textNode) return;
            this.emitter.once(emitter_default.events.SCROLL_UPDATE, (source, mutations) => {
              try {
                if (this.root.contains(native.start.node) && this.root.contains(native.end.node)) {
                  this.setNativeRange(native.start.node, native.start.offset, native.end.node, native.end.offset);
                }
                const triggeredByTyping = mutations.some((mutation) => mutation.type === "characterData" || mutation.type === "childList" || mutation.type === "attributes" && mutation.target === this.root);
                this.update(triggeredByTyping ? emitter_default.sources.SILENT : source);
              } catch (ignored) {
              }
            });
          });
          this.emitter.on(emitter_default.events.SCROLL_OPTIMIZE, (mutations, context) => {
            if (context.range) {
              const {
                startNode,
                startOffset,
                endNode,
                endOffset
              } = context.range;
              this.setNativeRange(startNode, startOffset, endNode, endOffset);
              this.update(emitter_default.sources.SILENT);
            }
          });
          this.update(emitter_default.sources.SILENT);
        }
        handleComposition() {
          this.emitter.on(emitter_default.events.COMPOSITION_BEFORE_START, () => {
            this.composing = true;
          });
          this.emitter.on(emitter_default.events.COMPOSITION_END, () => {
            this.composing = false;
            if (this.cursor.parent) {
              const range = this.cursor.restore();
              if (!range) return;
              setTimeout(() => {
                this.setNativeRange(range.startNode, range.startOffset, range.endNode, range.endOffset);
              }, 1);
            }
          });
        }
        handleDragging() {
          this.emitter.listenDOM("mousedown", document.body, () => {
            this.mouseDown = true;
          });
          this.emitter.listenDOM("mouseup", document.body, () => {
            this.mouseDown = false;
            this.update(emitter_default.sources.USER);
          });
        }
        focus() {
          if (this.hasFocus()) return;
          this.root.focus({
            preventScroll: true
          });
          this.setRange(this.savedRange);
        }
        format(format, value) {
          this.scroll.update();
          const nativeRange = this.getNativeRange();
          if (nativeRange == null || !nativeRange.native.collapsed || this.scroll.query(format, Scope.BLOCK)) return;
          if (nativeRange.start.node !== this.cursor.textNode) {
            const blot = this.scroll.find(nativeRange.start.node, false);
            if (blot == null) return;
            if (blot instanceof LeafBlot$1) {
              const after = blot.split(nativeRange.start.offset);
              blot.parent.insertBefore(this.cursor, after);
            } else {
              blot.insertBefore(this.cursor, nativeRange.start.node);
            }
            this.cursor.attach();
          }
          this.cursor.format(format, value);
          this.scroll.optimize();
          this.setNativeRange(this.cursor.textNode, this.cursor.textNode.data.length);
          this.update();
        }
        getBounds(index) {
          let length = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : 0;
          const scrollLength = this.scroll.length();
          index = Math.min(index, scrollLength - 1);
          length = Math.min(index + length, scrollLength - 1) - index;
          let node;
          let [leaf, offset] = this.scroll.leaf(index);
          if (leaf == null) return null;
          if (length > 0 && offset === leaf.length()) {
            const [next] = this.scroll.leaf(index + 1);
            if (next) {
              const [line] = this.scroll.line(index);
              const [nextLine] = this.scroll.line(index + 1);
              if (line === nextLine) {
                leaf = next;
                offset = 0;
              }
            }
          }
          [node, offset] = leaf.position(offset, true);
          const range = document.createRange();
          if (length > 0) {
            range.setStart(node, offset);
            [leaf, offset] = this.scroll.leaf(index + length);
            if (leaf == null) return null;
            [node, offset] = leaf.position(offset, true);
            range.setEnd(node, offset);
            return range.getBoundingClientRect();
          }
          let side = "left";
          let rect;
          if (node instanceof Text) {
            if (!node.data.length) {
              return null;
            }
            if (offset < node.data.length) {
              range.setStart(node, offset);
              range.setEnd(node, offset + 1);
            } else {
              range.setStart(node, offset - 1);
              range.setEnd(node, offset);
              side = "right";
            }
            rect = range.getBoundingClientRect();
          } else {
            if (!(leaf.domNode instanceof Element)) return null;
            rect = leaf.domNode.getBoundingClientRect();
            if (offset > 0) side = "right";
          }
          return {
            bottom: rect.top + rect.height,
            height: rect.height,
            left: rect[side],
            right: rect[side],
            top: rect.top,
            width: 0
          };
        }
        getNativeRange() {
          const selection = document.getSelection();
          if (selection == null || selection.rangeCount <= 0) return null;
          const nativeRange = selection.getRangeAt(0);
          if (nativeRange == null) return null;
          const range = this.normalizeNative(nativeRange);
          debug3.info("getNativeRange", range);
          return range;
        }
        getRange() {
          const root2 = this.scroll.domNode;
          if ("isConnected" in root2 && !root2.isConnected) {
            return [null, null];
          }
          const normalized = this.getNativeRange();
          if (normalized == null) return [null, null];
          const range = this.normalizedToRange(normalized);
          return [range, normalized];
        }
        hasFocus() {
          return document.activeElement === this.root || document.activeElement != null && contains(this.root, document.activeElement);
        }
        normalizedToRange(range) {
          const positions = [[range.start.node, range.start.offset]];
          if (!range.native.collapsed) {
            positions.push([range.end.node, range.end.offset]);
          }
          const indexes = positions.map((position) => {
            const [node, offset] = position;
            const blot = this.scroll.find(node, true);
            const index = blot.offset(this.scroll);
            if (offset === 0) {
              return index;
            }
            if (blot instanceof LeafBlot$1) {
              return index + blot.index(node, offset);
            }
            return index + blot.length();
          });
          const end = Math.min(Math.max(...indexes), this.scroll.length() - 1);
          const start2 = Math.min(end, ...indexes);
          return new Range(start2, end - start2);
        }
        normalizeNative(nativeRange) {
          if (!contains(this.root, nativeRange.startContainer) || !nativeRange.collapsed && !contains(this.root, nativeRange.endContainer)) {
            return null;
          }
          const range = {
            start: {
              node: nativeRange.startContainer,
              offset: nativeRange.startOffset
            },
            end: {
              node: nativeRange.endContainer,
              offset: nativeRange.endOffset
            },
            native: nativeRange
          };
          [range.start, range.end].forEach((position) => {
            let {
              node,
              offset
            } = position;
            while (!(node instanceof Text) && node.childNodes.length > 0) {
              if (node.childNodes.length > offset) {
                node = node.childNodes[offset];
                offset = 0;
              } else if (node.childNodes.length === offset) {
                node = node.lastChild;
                if (node instanceof Text) {
                  offset = node.data.length;
                } else if (node.childNodes.length > 0) {
                  offset = node.childNodes.length;
                } else {
                  offset = node.childNodes.length + 1;
                }
              } else {
                break;
              }
            }
            position.node = node;
            position.offset = offset;
          });
          return range;
        }
        rangeToNative(range) {
          const scrollLength = this.scroll.length();
          const getPosition = (index, inclusive) => {
            index = Math.min(scrollLength - 1, index);
            const [leaf, leafOffset] = this.scroll.leaf(index);
            return leaf ? leaf.position(leafOffset, inclusive) : [null, -1];
          };
          return [...getPosition(range.index, false), ...getPosition(range.index + range.length, true)];
        }
        setNativeRange(startNode, startOffset) {
          let endNode = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : startNode;
          let endOffset = arguments.length > 3 && arguments[3] !== void 0 ? arguments[3] : startOffset;
          let force = arguments.length > 4 && arguments[4] !== void 0 ? arguments[4] : false;
          debug3.info("setNativeRange", startNode, startOffset, endNode, endOffset);
          if (startNode != null && (this.root.parentNode == null || startNode.parentNode == null || // @ts-expect-error Fix me later
          endNode.parentNode == null)) {
            return;
          }
          const selection = document.getSelection();
          if (selection == null) return;
          if (startNode != null) {
            if (!this.hasFocus()) this.root.focus({
              preventScroll: true
            });
            const {
              native
            } = this.getNativeRange() || {};
            if (native == null || force || startNode !== native.startContainer || startOffset !== native.startOffset || endNode !== native.endContainer || endOffset !== native.endOffset) {
              if (startNode instanceof Element && startNode.tagName === "BR") {
                startOffset = Array.from(startNode.parentNode.childNodes).indexOf(startNode);
                startNode = startNode.parentNode;
              }
              if (endNode instanceof Element && endNode.tagName === "BR") {
                endOffset = Array.from(endNode.parentNode.childNodes).indexOf(endNode);
                endNode = endNode.parentNode;
              }
              const range = document.createRange();
              range.setStart(startNode, startOffset);
              range.setEnd(endNode, endOffset);
              selection.removeAllRanges();
              selection.addRange(range);
            }
          } else {
            selection.removeAllRanges();
            this.root.blur();
          }
        }
        setRange(range) {
          let force = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : false;
          let source = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : emitter_default.sources.API;
          if (typeof force === "string") {
            source = force;
            force = false;
          }
          debug3.info("setRange", range);
          if (range != null) {
            const args = this.rangeToNative(range);
            this.setNativeRange(...args, force);
          } else {
            this.setNativeRange(null);
          }
          this.update(source);
        }
        update() {
          let source = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : emitter_default.sources.USER;
          const oldRange = this.lastRange;
          const [lastRange, nativeRange] = this.getRange();
          this.lastRange = lastRange;
          this.lastNative = nativeRange;
          if (this.lastRange != null) {
            this.savedRange = this.lastRange;
          }
          if (!isEqual_default(oldRange, this.lastRange)) {
            if (!this.composing && nativeRange != null && nativeRange.native.collapsed && nativeRange.start.node !== this.cursor.textNode) {
              const range = this.cursor.restore();
              if (range) {
                this.setNativeRange(range.startNode, range.startOffset, range.endNode, range.endOffset);
              }
            }
            const args = [emitter_default.events.SELECTION_CHANGE, cloneDeep_default(this.lastRange), cloneDeep_default(oldRange), source];
            this.emitter.emit(emitter_default.events.EDITOR_CHANGE, ...args);
            if (source !== emitter_default.sources.SILENT) {
              this.emitter.emit(...args);
            }
          }
        }
      };
      selection_default = Selection;
    }
  });

  // node_modules/quill/core/editor.js
  function convertListHTML(items, lastIndent, types) {
    if (items.length === 0) {
      const [endTag2] = getListType(types.pop());
      if (lastIndent <= 0) {
        return `</li></${endTag2}>`;
      }
      return `</li></${endTag2}>${convertListHTML([], lastIndent - 1, types)}`;
    }
    const [{
      child,
      offset,
      length,
      indent,
      type
    }, ...rest] = items;
    const [tag, attribute] = getListType(type);
    if (indent > lastIndent) {
      types.push(type);
      if (indent === lastIndent + 1) {
        return `<${tag}><li${attribute}>${convertHTML(child, offset, length)}${convertListHTML(rest, indent, types)}`;
      }
      return `<${tag}><li>${convertListHTML(items, lastIndent + 1, types)}`;
    }
    const previousType = types[types.length - 1];
    if (indent === lastIndent && type === previousType) {
      return `</li><li${attribute}>${convertHTML(child, offset, length)}${convertListHTML(rest, indent, types)}`;
    }
    const [endTag] = getListType(types.pop());
    return `</li></${endTag}>${convertListHTML(items, lastIndent - 1, types)}`;
  }
  function convertHTML(blot, index, length) {
    let isRoot2 = arguments.length > 3 && arguments[3] !== void 0 ? arguments[3] : false;
    if ("html" in blot && typeof blot.html === "function") {
      return blot.html(index, length);
    }
    if (blot instanceof Text2) {
      const escapedText = escapeText(blot.value().slice(index, index + length));
      return escapedText.replaceAll(" ", "&nbsp;");
    }
    if (blot instanceof ParentBlot$1) {
      if (blot.statics.blotName === "list-container") {
        const items = [];
        blot.children.forEachAt(index, length, (child, offset, childLength) => {
          const formats = "formats" in child && typeof child.formats === "function" ? child.formats() : {};
          items.push({
            child,
            offset,
            length: childLength,
            indent: formats.indent || 0,
            type: formats.list
          });
        });
        return convertListHTML(items, -1, []);
      }
      const parts = [];
      blot.children.forEachAt(index, length, (child, offset, childLength) => {
        parts.push(convertHTML(child, offset, childLength));
      });
      if (isRoot2 || blot.statics.blotName === "list") {
        return parts.join("");
      }
      const {
        outerHTML,
        innerHTML
      } = blot.domNode;
      const [start2, end] = outerHTML.split(`>${innerHTML}<`);
      if (start2 === "<table") {
        return `<table style="border: 1px solid #000;">${parts.join("")}<${end}`;
      }
      return `${start2}>${parts.join("")}<${end}`;
    }
    return blot.domNode instanceof Element ? blot.domNode.outerHTML : "";
  }
  function combineFormats(formats, combined) {
    return Object.keys(combined).reduce((merged, name) => {
      if (formats[name] == null) return merged;
      const combinedValue = combined[name];
      if (combinedValue === formats[name]) {
        merged[name] = combinedValue;
      } else if (Array.isArray(combinedValue)) {
        if (combinedValue.indexOf(formats[name]) < 0) {
          merged[name] = combinedValue.concat([formats[name]]);
        } else {
          merged[name] = combinedValue;
        }
      } else {
        merged[name] = [combinedValue, formats[name]];
      }
      return merged;
    }, {});
  }
  function getListType(type) {
    const tag = type === "ordered" ? "ol" : "ul";
    switch (type) {
      case "checked":
        return [tag, ' data-list="checked"'];
      case "unchecked":
        return [tag, ' data-list="unchecked"'];
      default:
        return [tag, ""];
    }
  }
  function normalizeDelta(delta) {
    return delta.reduce((normalizedDelta, op) => {
      if (typeof op.insert === "string") {
        const text = op.insert.replace(/\r\n/g, "\n").replace(/\r/g, "\n");
        return normalizedDelta.insert(text, op.attributes);
      }
      return normalizedDelta.push(op);
    }, new import_quill_delta2.default());
  }
  function shiftRange(_ref, amount) {
    let {
      index,
      length
    } = _ref;
    return new Range(index + amount, length);
  }
  function splitOpLines(ops) {
    const split = [];
    ops.forEach((op) => {
      if (typeof op.insert === "string") {
        const lines = op.insert.split("\n");
        lines.forEach((line, index) => {
          if (index) split.push({
            insert: "\n",
            attributes: op.attributes
          });
          if (line) split.push({
            insert: line,
            attributes: op.attributes
          });
        });
      } else {
        split.push(op);
      }
    });
    return split;
  }
  var import_quill_delta2, ASCII, Editor, editor_default;
  var init_editor = __esm({
    "node_modules/quill/core/editor.js"() {
      init_lodash();
      init_parchment();
      import_quill_delta2 = __toESM(require_Delta(), 1);
      init_block();
      init_break();
      init_cursor();
      init_text();
      init_selection();
      ASCII = /^[ -~]*$/;
      Editor = class {
        constructor(scroll) {
          this.scroll = scroll;
          this.delta = this.getDelta();
        }
        applyDelta(delta) {
          this.scroll.update();
          let scrollLength = this.scroll.length();
          this.scroll.batchStart();
          const normalizedDelta = normalizeDelta(delta);
          const deleteDelta = new import_quill_delta2.default();
          const normalizedOps = splitOpLines(normalizedDelta.ops.slice());
          normalizedOps.reduce((index, op) => {
            const length = import_quill_delta2.Op.length(op);
            let attributes = op.attributes || {};
            let isImplicitNewlinePrepended = false;
            let isImplicitNewlineAppended = false;
            if (op.insert != null) {
              deleteDelta.retain(length);
              if (typeof op.insert === "string") {
                const text = op.insert;
                isImplicitNewlineAppended = !text.endsWith("\n") && (scrollLength <= index || !!this.scroll.descendant(BlockEmbed, index)[0]);
                this.scroll.insertAt(index, text);
                const [line, offset] = this.scroll.line(index);
                let formats = merge_default({}, bubbleFormats(line));
                if (line instanceof Block) {
                  const [leaf] = line.descendant(LeafBlot$1, offset);
                  if (leaf) {
                    formats = merge_default(formats, bubbleFormats(leaf));
                  }
                }
                attributes = import_quill_delta2.AttributeMap.diff(formats, attributes) || {};
              } else if (typeof op.insert === "object") {
                const key = Object.keys(op.insert)[0];
                if (key == null) return index;
                const isInlineEmbed = this.scroll.query(key, Scope.INLINE) != null;
                if (isInlineEmbed) {
                  if (scrollLength <= index || !!this.scroll.descendant(BlockEmbed, index)[0]) {
                    isImplicitNewlineAppended = true;
                  }
                } else if (index > 0) {
                  const [leaf, offset] = this.scroll.descendant(LeafBlot$1, index - 1);
                  if (leaf instanceof Text2) {
                    const text = leaf.value();
                    if (text[offset] !== "\n") {
                      isImplicitNewlinePrepended = true;
                    }
                  } else if (leaf instanceof EmbedBlot$1 && leaf.statics.scope === Scope.INLINE_BLOT) {
                    isImplicitNewlinePrepended = true;
                  }
                }
                this.scroll.insertAt(index, key, op.insert[key]);
                if (isInlineEmbed) {
                  const [leaf] = this.scroll.descendant(LeafBlot$1, index);
                  if (leaf) {
                    const formats = merge_default({}, bubbleFormats(leaf));
                    attributes = import_quill_delta2.AttributeMap.diff(formats, attributes) || {};
                  }
                }
              }
              scrollLength += length;
            } else {
              deleteDelta.push(op);
              if (op.retain !== null && typeof op.retain === "object") {
                const key = Object.keys(op.retain)[0];
                if (key == null) return index;
                this.scroll.updateEmbedAt(index, key, op.retain[key]);
              }
            }
            Object.keys(attributes).forEach((name) => {
              this.scroll.formatAt(index, length, name, attributes[name]);
            });
            const prependedLength = isImplicitNewlinePrepended ? 1 : 0;
            const addedLength = isImplicitNewlineAppended ? 1 : 0;
            scrollLength += prependedLength + addedLength;
            deleteDelta.retain(prependedLength);
            deleteDelta.delete(addedLength);
            return index + length + prependedLength + addedLength;
          }, 0);
          deleteDelta.reduce((index, op) => {
            if (typeof op.delete === "number") {
              this.scroll.deleteAt(index, op.delete);
              return index;
            }
            return index + import_quill_delta2.Op.length(op);
          }, 0);
          this.scroll.batchEnd();
          this.scroll.optimize();
          return this.update(normalizedDelta);
        }
        deleteText(index, length) {
          this.scroll.deleteAt(index, length);
          return this.update(new import_quill_delta2.default().retain(index).delete(length));
        }
        formatLine(index, length) {
          let formats = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : {};
          this.scroll.update();
          Object.keys(formats).forEach((format) => {
            this.scroll.lines(index, Math.max(length, 1)).forEach((line) => {
              line.format(format, formats[format]);
            });
          });
          this.scroll.optimize();
          const delta = new import_quill_delta2.default().retain(index).retain(length, cloneDeep_default(formats));
          return this.update(delta);
        }
        formatText(index, length) {
          let formats = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : {};
          Object.keys(formats).forEach((format) => {
            this.scroll.formatAt(index, length, format, formats[format]);
          });
          const delta = new import_quill_delta2.default().retain(index).retain(length, cloneDeep_default(formats));
          return this.update(delta);
        }
        getContents(index, length) {
          return this.delta.slice(index, index + length);
        }
        getDelta() {
          return this.scroll.lines().reduce((delta, line) => {
            return delta.concat(line.delta());
          }, new import_quill_delta2.default());
        }
        getFormat(index) {
          let length = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : 0;
          let lines = [];
          let leaves = [];
          if (length === 0) {
            this.scroll.path(index).forEach((path) => {
              const [blot] = path;
              if (blot instanceof Block) {
                lines.push(blot);
              } else if (blot instanceof LeafBlot$1) {
                leaves.push(blot);
              }
            });
          } else {
            lines = this.scroll.lines(index, length);
            leaves = this.scroll.descendants(LeafBlot$1, index, length);
          }
          const [lineFormats, leafFormats] = [lines, leaves].map((blots) => {
            const blot = blots.shift();
            if (blot == null) return {};
            let formats = bubbleFormats(blot);
            while (Object.keys(formats).length > 0) {
              const blot2 = blots.shift();
              if (blot2 == null) return formats;
              formats = combineFormats(bubbleFormats(blot2), formats);
            }
            return formats;
          });
          return {
            ...lineFormats,
            ...leafFormats
          };
        }
        getHTML(index, length) {
          const [line, lineOffset] = this.scroll.line(index);
          if (line) {
            const lineLength = line.length();
            const isWithinLine = line.length() >= lineOffset + length;
            if (isWithinLine && !(lineOffset === 0 && length === lineLength)) {
              return convertHTML(line, lineOffset, length, true);
            }
            return convertHTML(this.scroll, index, length, true);
          }
          return "";
        }
        getText(index, length) {
          return this.getContents(index, length).filter((op) => typeof op.insert === "string").map((op) => op.insert).join("");
        }
        insertContents(index, contents) {
          const normalizedDelta = normalizeDelta(contents);
          const change = new import_quill_delta2.default().retain(index).concat(normalizedDelta);
          this.scroll.insertContents(index, normalizedDelta);
          return this.update(change);
        }
        insertEmbed(index, embed, value) {
          this.scroll.insertAt(index, embed, value);
          return this.update(new import_quill_delta2.default().retain(index).insert({
            [embed]: value
          }));
        }
        insertText(index, text) {
          let formats = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : {};
          text = text.replace(/\r\n/g, "\n").replace(/\r/g, "\n");
          this.scroll.insertAt(index, text);
          Object.keys(formats).forEach((format) => {
            this.scroll.formatAt(index, text.length, format, formats[format]);
          });
          return this.update(new import_quill_delta2.default().retain(index).insert(text, cloneDeep_default(formats)));
        }
        isBlank() {
          if (this.scroll.children.length === 0) return true;
          if (this.scroll.children.length > 1) return false;
          const blot = this.scroll.children.head;
          if (blot?.statics.blotName !== Block.blotName) return false;
          const block = blot;
          if (block.children.length > 1) return false;
          return block.children.head instanceof break_default;
        }
        removeFormat(index, length) {
          const text = this.getText(index, length);
          const [line, offset] = this.scroll.line(index + length);
          let suffixLength = 0;
          let suffix = new import_quill_delta2.default();
          if (line != null) {
            suffixLength = line.length() - offset;
            suffix = line.delta().slice(offset, offset + suffixLength - 1).insert("\n");
          }
          const contents = this.getContents(index, length + suffixLength);
          const diff = contents.diff(new import_quill_delta2.default().insert(text).concat(suffix));
          const delta = new import_quill_delta2.default().retain(index).concat(diff);
          return this.applyDelta(delta);
        }
        update(change) {
          let mutations = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : [];
          let selectionInfo = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : void 0;
          const oldDelta = this.delta;
          if (mutations.length === 1 && mutations[0].type === "characterData" && // @ts-expect-error Fix me later
          mutations[0].target.data.match(ASCII) && this.scroll.find(mutations[0].target)) {
            const textBlot = this.scroll.find(mutations[0].target);
            const formats = bubbleFormats(textBlot);
            const index = textBlot.offset(this.scroll);
            const oldValue = mutations[0].oldValue.replace(cursor_default.CONTENTS, "");
            const oldText = new import_quill_delta2.default().insert(oldValue);
            const newText = new import_quill_delta2.default().insert(textBlot.value());
            const relativeSelectionInfo = selectionInfo && {
              oldRange: shiftRange(selectionInfo.oldRange, -index),
              newRange: shiftRange(selectionInfo.newRange, -index)
            };
            const diffDelta = new import_quill_delta2.default().retain(index).concat(oldText.diff(newText, relativeSelectionInfo));
            change = diffDelta.reduce((delta, op) => {
              if (op.insert) {
                return delta.insert(op.insert, formats);
              }
              return delta.push(op);
            }, new import_quill_delta2.default());
            this.delta = oldDelta.compose(change);
          } else {
            this.delta = this.getDelta();
            if (!change || !isEqual_default(oldDelta.compose(change), this.delta)) {
              change = oldDelta.diff(this.delta, selectionInfo);
            }
          }
          return change;
        }
      };
      editor_default = Editor;
    }
  });

  // node_modules/quill/core/module.js
  var Module, module_default2;
  var init_module = __esm({
    "node_modules/quill/core/module.js"() {
      Module = class {
        static DEFAULTS = {};
        constructor(quill) {
          let options = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : {};
          this.quill = quill;
          this.options = options;
        }
      };
      module_default2 = Module;
    }
  });

  // node_modules/quill/blots/embed.js
  var GUARD_TEXT, Embed, embed_default;
  var init_embed = __esm({
    "node_modules/quill/blots/embed.js"() {
      init_parchment();
      init_text();
      GUARD_TEXT = "\uFEFF";
      Embed = class extends EmbedBlot$1 {
        constructor(scroll, node) {
          super(scroll, node);
          this.contentNode = document.createElement("span");
          this.contentNode.setAttribute("contenteditable", "false");
          Array.from(this.domNode.childNodes).forEach((childNode) => {
            this.contentNode.appendChild(childNode);
          });
          this.leftGuard = document.createTextNode(GUARD_TEXT);
          this.rightGuard = document.createTextNode(GUARD_TEXT);
          this.domNode.appendChild(this.leftGuard);
          this.domNode.appendChild(this.contentNode);
          this.domNode.appendChild(this.rightGuard);
        }
        index(node, offset) {
          if (node === this.leftGuard) return 0;
          if (node === this.rightGuard) return 1;
          return super.index(node, offset);
        }
        restore(node) {
          let range = null;
          let textNode;
          const text = node.data.split(GUARD_TEXT).join("");
          if (node === this.leftGuard) {
            if (this.prev instanceof Text2) {
              const prevLength = this.prev.length();
              this.prev.insertAt(prevLength, text);
              range = {
                startNode: this.prev.domNode,
                startOffset: prevLength + text.length
              };
            } else {
              textNode = document.createTextNode(text);
              this.parent.insertBefore(this.scroll.create(textNode), this);
              range = {
                startNode: textNode,
                startOffset: text.length
              };
            }
          } else if (node === this.rightGuard) {
            if (this.next instanceof Text2) {
              this.next.insertAt(0, text);
              range = {
                startNode: this.next.domNode,
                startOffset: text.length
              };
            } else {
              textNode = document.createTextNode(text);
              this.parent.insertBefore(this.scroll.create(textNode), this.next);
              range = {
                startNode: textNode,
                startOffset: text.length
              };
            }
          }
          node.data = GUARD_TEXT;
          return range;
        }
        update(mutations, context) {
          mutations.forEach((mutation) => {
            if (mutation.type === "characterData" && (mutation.target === this.leftGuard || mutation.target === this.rightGuard)) {
              const range = this.restore(mutation.target);
              if (range) context.range = range;
            }
          });
        }
      };
      embed_default = Embed;
    }
  });

  // node_modules/quill/core/composition.js
  var Composition, composition_default;
  var init_composition = __esm({
    "node_modules/quill/core/composition.js"() {
      init_embed();
      init_emitter();
      Composition = class {
        isComposing = false;
        constructor(scroll, emitter) {
          this.scroll = scroll;
          this.emitter = emitter;
          this.setupListeners();
        }
        setupListeners() {
          this.scroll.domNode.addEventListener("compositionstart", (event) => {
            if (!this.isComposing) {
              this.handleCompositionStart(event);
            }
          });
          this.scroll.domNode.addEventListener("compositionend", (event) => {
            if (this.isComposing) {
              queueMicrotask(() => {
                this.handleCompositionEnd(event);
              });
            }
          });
        }
        handleCompositionStart(event) {
          const blot = event.target instanceof Node ? this.scroll.find(event.target, true) : null;
          if (blot && !(blot instanceof embed_default)) {
            this.emitter.emit(emitter_default.events.COMPOSITION_BEFORE_START, event);
            this.scroll.batchStart();
            this.emitter.emit(emitter_default.events.COMPOSITION_START, event);
            this.isComposing = true;
          }
        }
        handleCompositionEnd(event) {
          this.emitter.emit(emitter_default.events.COMPOSITION_BEFORE_END, event);
          this.scroll.batchEnd();
          this.emitter.emit(emitter_default.events.COMPOSITION_END, event);
          this.isComposing = false;
        }
      };
      composition_default = Composition;
    }
  });

  // node_modules/quill/core/theme.js
  var Theme, theme_default;
  var init_theme = __esm({
    "node_modules/quill/core/theme.js"() {
      Theme = class _Theme {
        static DEFAULTS = {
          modules: {}
        };
        static themes = {
          default: _Theme
        };
        modules = {};
        constructor(quill, options) {
          this.quill = quill;
          this.options = options;
        }
        init() {
          Object.keys(this.options.modules).forEach((name) => {
            if (this.modules[name] == null) {
              this.addModule(name);
            }
          });
        }
        addModule(name) {
          const ModuleClass = this.quill.constructor.import(`modules/${name}`);
          this.modules[name] = new ModuleClass(this.quill, this.options.modules[name] || {});
          return this.modules[name];
        }
      };
      theme_default = Theme;
    }
  });

  // node_modules/quill/core/utils/scrollRectIntoView.js
  var getParentElement, getElementRect, paddingValueToInt, getScrollDistance, scrollRectIntoView, scrollRectIntoView_default;
  var init_scrollRectIntoView = __esm({
    "node_modules/quill/core/utils/scrollRectIntoView.js"() {
      getParentElement = (element) => element.parentElement || element.getRootNode().host || null;
      getElementRect = (element) => {
        const rect = element.getBoundingClientRect();
        const scaleX = "offsetWidth" in element && Math.abs(rect.width) / element.offsetWidth || 1;
        const scaleY = "offsetHeight" in element && Math.abs(rect.height) / element.offsetHeight || 1;
        return {
          top: rect.top,
          right: rect.left + element.clientWidth * scaleX,
          bottom: rect.top + element.clientHeight * scaleY,
          left: rect.left
        };
      };
      paddingValueToInt = (value) => {
        const number = parseInt(value, 10);
        return Number.isNaN(number) ? 0 : number;
      };
      getScrollDistance = (targetStart, targetEnd, scrollStart, scrollEnd, scrollPaddingStart, scrollPaddingEnd) => {
        if (targetStart < scrollStart && targetEnd > scrollEnd) {
          return 0;
        }
        if (targetStart < scrollStart) {
          return -(scrollStart - targetStart + scrollPaddingStart);
        }
        if (targetEnd > scrollEnd) {
          return targetEnd - targetStart > scrollEnd - scrollStart ? targetStart + scrollPaddingStart - scrollStart : targetEnd - scrollEnd + scrollPaddingEnd;
        }
        return 0;
      };
      scrollRectIntoView = (root2, targetRect) => {
        const document2 = root2.ownerDocument;
        let rect = targetRect;
        let current = root2;
        while (current) {
          const isDocumentBody = current === document2.body;
          const bounding = isDocumentBody ? {
            top: 0,
            right: window.visualViewport?.width ?? document2.documentElement.clientWidth,
            bottom: window.visualViewport?.height ?? document2.documentElement.clientHeight,
            left: 0
          } : getElementRect(current);
          const style = getComputedStyle(current);
          const scrollDistanceX = getScrollDistance(rect.left, rect.right, bounding.left, bounding.right, paddingValueToInt(style.scrollPaddingLeft), paddingValueToInt(style.scrollPaddingRight));
          const scrollDistanceY = getScrollDistance(rect.top, rect.bottom, bounding.top, bounding.bottom, paddingValueToInt(style.scrollPaddingTop), paddingValueToInt(style.scrollPaddingBottom));
          if (scrollDistanceX || scrollDistanceY) {
            if (isDocumentBody) {
              document2.defaultView?.scrollBy(scrollDistanceX, scrollDistanceY);
            } else {
              const {
                scrollLeft,
                scrollTop
              } = current;
              if (scrollDistanceY) {
                current.scrollTop += scrollDistanceY;
              }
              if (scrollDistanceX) {
                current.scrollLeft += scrollDistanceX;
              }
              const scrolledLeft = current.scrollLeft - scrollLeft;
              const scrolledTop = current.scrollTop - scrollTop;
              rect = {
                left: rect.left - scrolledLeft,
                top: rect.top - scrolledTop,
                right: rect.right - scrolledLeft,
                bottom: rect.bottom - scrolledTop
              };
            }
          }
          current = isDocumentBody || style.position === "fixed" ? null : getParentElement(current);
        }
      };
      scrollRectIntoView_default = scrollRectIntoView;
    }
  });

  // node_modules/quill/core/utils/createRegistryWithFormats.js
  var MAX_REGISTER_ITERATIONS, CORE_FORMATS, createRegistryWithFormats, createRegistryWithFormats_default;
  var init_createRegistryWithFormats = __esm({
    "node_modules/quill/core/utils/createRegistryWithFormats.js"() {
      init_parchment();
      MAX_REGISTER_ITERATIONS = 100;
      CORE_FORMATS = ["block", "break", "cursor", "inline", "scroll", "text"];
      createRegistryWithFormats = (formats, sourceRegistry, debug8) => {
        const registry = new Registry();
        CORE_FORMATS.forEach((name) => {
          const coreBlot = sourceRegistry.query(name);
          if (coreBlot) registry.register(coreBlot);
        });
        formats.forEach((name) => {
          let format = sourceRegistry.query(name);
          if (!format) {
            debug8.error(`Cannot register "${name}" specified in "formats" config. Are you sure it was registered?`);
          }
          let iterations = 0;
          while (format) {
            registry.register(format);
            format = "blotName" in format ? format.requiredContainer ?? null : null;
            iterations += 1;
            if (iterations > MAX_REGISTER_ITERATIONS) {
              debug8.error(`Cycle detected in registering blot requiredContainer: "${name}"`);
              break;
            }
          }
        });
        return registry;
      };
      createRegistryWithFormats_default = createRegistryWithFormats;
    }
  });

  // node_modules/quill/core/quill.js
  function resolveSelector(selector) {
    return typeof selector === "string" ? document.querySelector(selector) : selector;
  }
  function expandModuleConfig(config4) {
    return Object.entries(config4 ?? {}).reduce((expanded, _ref) => {
      let [key, value] = _ref;
      return {
        ...expanded,
        [key]: value === true ? {} : value
      };
    }, {});
  }
  function omitUndefinedValuesFromOptions(obj) {
    return Object.fromEntries(Object.entries(obj).filter((entry) => entry[1] !== void 0));
  }
  function expandConfig(containerOrSelector, options) {
    const container = resolveSelector(containerOrSelector);
    if (!container) {
      throw new Error("Invalid Quill container");
    }
    const shouldUseDefaultTheme = !options.theme || options.theme === Quill.DEFAULTS.theme;
    const theme = shouldUseDefaultTheme ? theme_default : Quill.import(`themes/${options.theme}`);
    if (!theme) {
      throw new Error(`Invalid theme ${options.theme}. Did you register it?`);
    }
    const {
      modules: quillModuleDefaults,
      ...quillDefaults
    } = Quill.DEFAULTS;
    const {
      modules: themeModuleDefaults,
      ...themeDefaults
    } = theme.DEFAULTS;
    let userModuleOptions = expandModuleConfig(options.modules);
    if (userModuleOptions != null && userModuleOptions.toolbar && userModuleOptions.toolbar.constructor !== Object) {
      userModuleOptions = {
        ...userModuleOptions,
        toolbar: {
          container: userModuleOptions.toolbar
        }
      };
    }
    const modules = merge_default({}, expandModuleConfig(quillModuleDefaults), expandModuleConfig(themeModuleDefaults), userModuleOptions);
    const config4 = {
      ...quillDefaults,
      ...omitUndefinedValuesFromOptions(themeDefaults),
      ...omitUndefinedValuesFromOptions(options)
    };
    let registry = options.registry;
    if (registry) {
      if (options.formats) {
        debug4.warn('Ignoring "formats" option because "registry" is specified');
      }
    } else {
      registry = options.formats ? createRegistryWithFormats_default(options.formats, config4.registry, debug4) : config4.registry;
    }
    return {
      ...config4,
      registry,
      container,
      theme,
      modules: Object.entries(modules).reduce((modulesWithDefaults, _ref2) => {
        let [name, value] = _ref2;
        if (!value) return modulesWithDefaults;
        const moduleClass = Quill.import(`modules/${name}`);
        if (moduleClass == null) {
          debug4.error(`Cannot load ${name} module. Are you sure you registered it?`);
          return modulesWithDefaults;
        }
        return {
          ...modulesWithDefaults,
          // @ts-expect-error
          [name]: merge_default({}, moduleClass.DEFAULTS || {}, value)
        };
      }, {}),
      bounds: resolveSelector(config4.bounds)
    };
  }
  function modify(modifier, source, index, shift) {
    if (!this.isEnabled() && source === emitter_default.sources.USER && !this.allowReadOnlyEdits) {
      return new import_quill_delta3.default();
    }
    let range = index == null ? null : this.getSelection();
    const oldDelta = this.editor.delta;
    const change = modifier();
    if (range != null) {
      if (index === true) {
        index = range.index;
      }
      if (shift == null) {
        range = shiftRange2(range, change, source);
      } else if (shift !== 0) {
        range = shiftRange2(range, index, shift, source);
      }
      this.setSelection(range, emitter_default.sources.SILENT);
    }
    if (change.length() > 0) {
      const args = [emitter_default.events.TEXT_CHANGE, change, oldDelta, source];
      this.emitter.emit(emitter_default.events.EDITOR_CHANGE, ...args);
      if (source !== emitter_default.sources.SILENT) {
        this.emitter.emit(...args);
      }
    }
    return change;
  }
  function overload(index, length, name, value, source) {
    let formats = {};
    if (typeof index.index === "number" && typeof index.length === "number") {
      if (typeof length !== "number") {
        source = value;
        value = name;
        name = length;
        length = index.length;
        index = index.index;
      } else {
        length = index.length;
        index = index.index;
      }
    } else if (typeof length !== "number") {
      source = value;
      value = name;
      name = length;
      length = 0;
    }
    if (typeof name === "object") {
      formats = name;
      source = value;
    } else if (typeof name === "string") {
      if (value != null) {
        formats[name] = value;
      } else {
        source = name;
      }
    }
    source = source || emitter_default.sources.API;
    return [index, length, formats, source];
  }
  function shiftRange2(range, index, lengthOrSource, source) {
    const length = typeof lengthOrSource === "number" ? lengthOrSource : 0;
    if (range == null) return null;
    let start2;
    let end;
    if (index && typeof index.transformPosition === "function") {
      [start2, end] = [range.index, range.index + range.length].map((pos) => (
        // @ts-expect-error -- TODO: add a better type guard around `index`
        index.transformPosition(pos, source !== emitter_default.sources.USER)
      ));
    } else {
      [start2, end] = [range.index, range.index + range.length].map((pos) => {
        if (pos < index || pos === index && source === emitter_default.sources.USER) return pos;
        if (length >= 0) {
          return pos + length;
        }
        return Math.max(index, pos + length);
      });
    }
    return new Range(start2, end - start2);
  }
  var import_quill_delta3, debug4, globalRegistry, Quill;
  var init_quill = __esm({
    "node_modules/quill/core/quill.js"() {
      init_lodash();
      init_parchment();
      import_quill_delta3 = __toESM(require_Delta(), 1);
      init_editor();
      init_emitter();
      init_instances();
      init_logger();
      init_module();
      init_selection();
      init_composition();
      init_theme();
      init_scrollRectIntoView();
      init_createRegistryWithFormats();
      debug4 = logger_default("quill");
      globalRegistry = new Registry();
      ParentBlot$1.uiClass = "ql-ui";
      Quill = class _Quill {
        static DEFAULTS = {
          bounds: null,
          modules: {
            clipboard: true,
            keyboard: true,
            history: true,
            uploader: true
          },
          placeholder: "",
          readOnly: false,
          registry: globalRegistry,
          theme: "default"
        };
        static events = emitter_default.events;
        static sources = emitter_default.sources;
        static version = false ? "dev" : "2.0.3";
        static imports = {
          delta: import_quill_delta3.default,
          parchment: parchment_exports,
          "core/module": module_default2,
          "core/theme": theme_default
        };
        static debug(limit) {
          if (limit === true) {
            limit = "log";
          }
          logger_default.level(limit);
        }
        static find(node) {
          let bubble = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : false;
          return instances_default.get(node) || globalRegistry.find(node, bubble);
        }
        static import(name) {
          if (this.imports[name] == null) {
            debug4.error(`Cannot import ${name}. Are you sure it was registered?`);
          }
          return this.imports[name];
        }
        static register() {
          if (typeof (arguments.length <= 0 ? void 0 : arguments[0]) !== "string") {
            const target = arguments.length <= 0 ? void 0 : arguments[0];
            const overwrite = !!(arguments.length <= 1 ? void 0 : arguments[1]);
            const name = "attrName" in target ? target.attrName : target.blotName;
            if (typeof name === "string") {
              this.register(`formats/${name}`, target, overwrite);
            } else {
              Object.keys(target).forEach((key) => {
                this.register(key, target[key], overwrite);
              });
            }
          } else {
            const path = arguments.length <= 0 ? void 0 : arguments[0];
            const target = arguments.length <= 1 ? void 0 : arguments[1];
            const overwrite = !!(arguments.length <= 2 ? void 0 : arguments[2]);
            if (this.imports[path] != null && !overwrite) {
              debug4.warn(`Overwriting ${path} with`, target);
            }
            this.imports[path] = target;
            if ((path.startsWith("blots/") || path.startsWith("formats/")) && target && typeof target !== "boolean" && target.blotName !== "abstract") {
              globalRegistry.register(target);
            }
            if (typeof target.register === "function") {
              target.register(globalRegistry);
            }
          }
        }
        constructor(container) {
          let options = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : {};
          this.options = expandConfig(container, options);
          this.container = this.options.container;
          if (this.container == null) {
            debug4.error("Invalid Quill container", container);
            return;
          }
          if (this.options.debug) {
            _Quill.debug(this.options.debug);
          }
          const html = this.container.innerHTML.trim();
          this.container.classList.add("ql-container");
          this.container.innerHTML = "";
          instances_default.set(this.container, this);
          this.root = this.addContainer("ql-editor");
          this.root.classList.add("ql-blank");
          this.emitter = new emitter_default();
          const scrollBlotName = ScrollBlot$1.blotName;
          const ScrollBlot2 = this.options.registry.query(scrollBlotName);
          if (!ScrollBlot2 || !("blotName" in ScrollBlot2)) {
            throw new Error(`Cannot initialize Quill without "${scrollBlotName}" blot`);
          }
          this.scroll = new ScrollBlot2(this.options.registry, this.root, {
            emitter: this.emitter
          });
          this.editor = new editor_default(this.scroll);
          this.selection = new selection_default(this.scroll, this.emitter);
          this.composition = new composition_default(this.scroll, this.emitter);
          this.theme = new this.options.theme(this, this.options);
          this.keyboard = this.theme.addModule("keyboard");
          this.clipboard = this.theme.addModule("clipboard");
          this.history = this.theme.addModule("history");
          this.uploader = this.theme.addModule("uploader");
          this.theme.addModule("input");
          this.theme.addModule("uiNode");
          this.theme.init();
          this.emitter.on(emitter_default.events.EDITOR_CHANGE, (type) => {
            if (type === emitter_default.events.TEXT_CHANGE) {
              this.root.classList.toggle("ql-blank", this.editor.isBlank());
            }
          });
          this.emitter.on(emitter_default.events.SCROLL_UPDATE, (source, mutations) => {
            const oldRange = this.selection.lastRange;
            const [newRange] = this.selection.getRange();
            const selectionInfo = oldRange && newRange ? {
              oldRange,
              newRange
            } : void 0;
            modify.call(this, () => this.editor.update(null, mutations, selectionInfo), source);
          });
          this.emitter.on(emitter_default.events.SCROLL_EMBED_UPDATE, (blot, delta) => {
            const oldRange = this.selection.lastRange;
            const [newRange] = this.selection.getRange();
            const selectionInfo = oldRange && newRange ? {
              oldRange,
              newRange
            } : void 0;
            modify.call(this, () => {
              const change = new import_quill_delta3.default().retain(blot.offset(this)).retain({
                [blot.statics.blotName]: delta
              });
              return this.editor.update(change, [], selectionInfo);
            }, _Quill.sources.USER);
          });
          if (html) {
            const contents = this.clipboard.convert({
              html: `${html}<p><br></p>`,
              text: "\n"
            });
            this.setContents(contents);
          }
          this.history.clear();
          if (this.options.placeholder) {
            this.root.setAttribute("data-placeholder", this.options.placeholder);
          }
          if (this.options.readOnly) {
            this.disable();
          }
          this.allowReadOnlyEdits = false;
        }
        addContainer(container) {
          let refNode = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : null;
          if (typeof container === "string") {
            const className = container;
            container = document.createElement("div");
            container.classList.add(className);
          }
          this.container.insertBefore(container, refNode);
          return container;
        }
        blur() {
          this.selection.setRange(null);
        }
        deleteText(index, length, source) {
          [index, length, , source] = overload(index, length, source);
          return modify.call(this, () => {
            return this.editor.deleteText(index, length);
          }, source, index, -1 * length);
        }
        disable() {
          this.enable(false);
        }
        editReadOnly(modifier) {
          this.allowReadOnlyEdits = true;
          const value = modifier();
          this.allowReadOnlyEdits = false;
          return value;
        }
        enable() {
          let enabled = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : true;
          this.scroll.enable(enabled);
          this.container.classList.toggle("ql-disabled", !enabled);
        }
        focus() {
          let options = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : {};
          this.selection.focus();
          if (!options.preventScroll) {
            this.scrollSelectionIntoView();
          }
        }
        format(name, value) {
          let source = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : emitter_default.sources.API;
          return modify.call(this, () => {
            const range = this.getSelection(true);
            let change = new import_quill_delta3.default();
            if (range == null) return change;
            if (this.scroll.query(name, Scope.BLOCK)) {
              change = this.editor.formatLine(range.index, range.length, {
                [name]: value
              });
            } else if (range.length === 0) {
              this.selection.format(name, value);
              return change;
            } else {
              change = this.editor.formatText(range.index, range.length, {
                [name]: value
              });
            }
            this.setSelection(range, emitter_default.sources.SILENT);
            return change;
          }, source);
        }
        formatLine(index, length, name, value, source) {
          let formats;
          [index, length, formats, source] = overload(
            index,
            length,
            // @ts-expect-error
            name,
            value,
            source
          );
          return modify.call(this, () => {
            return this.editor.formatLine(index, length, formats);
          }, source, index, 0);
        }
        formatText(index, length, name, value, source) {
          let formats;
          [index, length, formats, source] = overload(
            // @ts-expect-error
            index,
            length,
            name,
            value,
            source
          );
          return modify.call(this, () => {
            return this.editor.formatText(index, length, formats);
          }, source, index, 0);
        }
        getBounds(index) {
          let length = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : 0;
          let bounds = null;
          if (typeof index === "number") {
            bounds = this.selection.getBounds(index, length);
          } else {
            bounds = this.selection.getBounds(index.index, index.length);
          }
          if (!bounds) return null;
          const containerBounds = this.container.getBoundingClientRect();
          return {
            bottom: bounds.bottom - containerBounds.top,
            height: bounds.height,
            left: bounds.left - containerBounds.left,
            right: bounds.right - containerBounds.left,
            top: bounds.top - containerBounds.top,
            width: bounds.width
          };
        }
        getContents() {
          let index = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : 0;
          let length = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : this.getLength() - index;
          [index, length] = overload(index, length);
          return this.editor.getContents(index, length);
        }
        getFormat() {
          let index = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : this.getSelection(true);
          let length = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : 0;
          if (typeof index === "number") {
            return this.editor.getFormat(index, length);
          }
          return this.editor.getFormat(index.index, index.length);
        }
        getIndex(blot) {
          return blot.offset(this.scroll);
        }
        getLength() {
          return this.scroll.length();
        }
        getLeaf(index) {
          return this.scroll.leaf(index);
        }
        getLine(index) {
          return this.scroll.line(index);
        }
        getLines() {
          let index = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : 0;
          let length = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : Number.MAX_VALUE;
          if (typeof index !== "number") {
            return this.scroll.lines(index.index, index.length);
          }
          return this.scroll.lines(index, length);
        }
        getModule(name) {
          return this.theme.modules[name];
        }
        getSelection() {
          let focus = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : false;
          if (focus) this.focus();
          this.update();
          return this.selection.getRange()[0];
        }
        getSemanticHTML() {
          let index = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : 0;
          let length = arguments.length > 1 ? arguments[1] : void 0;
          if (typeof index === "number") {
            length = length ?? this.getLength() - index;
          }
          [index, length] = overload(index, length);
          return this.editor.getHTML(index, length);
        }
        getText() {
          let index = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : 0;
          let length = arguments.length > 1 ? arguments[1] : void 0;
          if (typeof index === "number") {
            length = length ?? this.getLength() - index;
          }
          [index, length] = overload(index, length);
          return this.editor.getText(index, length);
        }
        hasFocus() {
          return this.selection.hasFocus();
        }
        insertEmbed(index, embed, value) {
          let source = arguments.length > 3 && arguments[3] !== void 0 ? arguments[3] : _Quill.sources.API;
          return modify.call(this, () => {
            return this.editor.insertEmbed(index, embed, value);
          }, source, index);
        }
        insertText(index, text, name, value, source) {
          let formats;
          [index, , formats, source] = overload(index, 0, name, value, source);
          return modify.call(this, () => {
            return this.editor.insertText(index, text, formats);
          }, source, index, text.length);
        }
        isEnabled() {
          return this.scroll.isEnabled();
        }
        off() {
          return this.emitter.off(...arguments);
        }
        on() {
          return this.emitter.on(...arguments);
        }
        once() {
          return this.emitter.once(...arguments);
        }
        removeFormat(index, length, source) {
          [index, length, , source] = overload(index, length, source);
          return modify.call(this, () => {
            return this.editor.removeFormat(index, length);
          }, source, index);
        }
        scrollRectIntoView(rect) {
          scrollRectIntoView_default(this.root, rect);
        }
        /**
         * @deprecated Use Quill#scrollSelectionIntoView() instead.
         */
        scrollIntoView() {
          console.warn("Quill#scrollIntoView() has been deprecated and will be removed in the near future. Please use Quill#scrollSelectionIntoView() instead.");
          this.scrollSelectionIntoView();
        }
        /**
         * Scroll the current selection into the visible area.
         * If the selection is already visible, no scrolling will occur.
         */
        scrollSelectionIntoView() {
          const range = this.selection.lastRange;
          const bounds = range && this.selection.getBounds(range.index, range.length);
          if (bounds) {
            this.scrollRectIntoView(bounds);
          }
        }
        setContents(delta) {
          let source = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : emitter_default.sources.API;
          return modify.call(this, () => {
            delta = new import_quill_delta3.default(delta);
            const length = this.getLength();
            const delete1 = this.editor.deleteText(0, length);
            const applied = this.editor.insertContents(0, delta);
            const delete2 = this.editor.deleteText(this.getLength() - 1, 1);
            return delete1.compose(applied).compose(delete2);
          }, source);
        }
        setSelection(index, length, source) {
          if (index == null) {
            this.selection.setRange(null, length || _Quill.sources.API);
          } else {
            [index, length, , source] = overload(index, length, source);
            this.selection.setRange(new Range(Math.max(0, index), length), source);
            if (source !== emitter_default.sources.SILENT) {
              this.scrollSelectionIntoView();
            }
          }
        }
        setText(text) {
          let source = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : emitter_default.sources.API;
          const delta = new import_quill_delta3.default().insert(text);
          return this.setContents(delta, source);
        }
        update() {
          let source = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : emitter_default.sources.USER;
          const change = this.scroll.update(source);
          this.selection.update(source);
          return change;
        }
        updateContents(delta) {
          let source = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : emitter_default.sources.API;
          return modify.call(this, () => {
            delta = new import_quill_delta3.default(delta);
            return this.editor.applyDelta(delta);
          }, source, true);
        }
      };
    }
  });

  // node_modules/quill/blots/container.js
  var Container, container_default;
  var init_container = __esm({
    "node_modules/quill/blots/container.js"() {
      init_parchment();
      Container = class extends ContainerBlot$1 {
      };
      container_default = Container;
    }
  });

  // node_modules/quill/blots/scroll.js
  function isLine(blot) {
    return blot instanceof Block || blot instanceof BlockEmbed;
  }
  function isUpdatable(blot) {
    return typeof blot.updateContent === "function";
  }
  function insertInlineContents(parent, index, inlineContents) {
    inlineContents.reduce((index2, op) => {
      const length = import_quill_delta4.Op.length(op);
      let attributes = op.attributes || {};
      if (op.insert != null) {
        if (typeof op.insert === "string") {
          const text = op.insert;
          parent.insertAt(index2, text);
          const [leaf] = parent.descendant(LeafBlot$1, index2);
          const formats = bubbleFormats(leaf);
          attributes = import_quill_delta4.AttributeMap.diff(formats, attributes) || {};
        } else if (typeof op.insert === "object") {
          const key = Object.keys(op.insert)[0];
          if (key == null) return index2;
          parent.insertAt(index2, key, op.insert[key]);
          const isInlineEmbed = parent.scroll.query(key, Scope.INLINE) != null;
          if (isInlineEmbed) {
            const [leaf] = parent.descendant(LeafBlot$1, index2);
            const formats = bubbleFormats(leaf);
            attributes = import_quill_delta4.AttributeMap.diff(formats, attributes) || {};
          }
        }
      }
      Object.keys(attributes).forEach((key) => {
        parent.formatAt(index2, length, key, attributes[key]);
      });
      return index2 + length;
    }, index);
  }
  var import_quill_delta4, Scroll, scroll_default;
  var init_scroll = __esm({
    "node_modules/quill/blots/scroll.js"() {
      init_parchment();
      import_quill_delta4 = __toESM(require_Delta(), 1);
      init_emitter();
      init_block();
      init_break();
      init_container();
      Scroll = class extends ScrollBlot$1 {
        static blotName = "scroll";
        static className = "ql-editor";
        static tagName = "DIV";
        static defaultChild = Block;
        static allowedChildren = [Block, BlockEmbed, container_default];
        constructor(registry, domNode, _ref) {
          let {
            emitter
          } = _ref;
          super(registry, domNode);
          this.emitter = emitter;
          this.batch = false;
          this.optimize();
          this.enable();
          this.domNode.addEventListener("dragstart", (e) => this.handleDragStart(e));
        }
        batchStart() {
          if (!Array.isArray(this.batch)) {
            this.batch = [];
          }
        }
        batchEnd() {
          if (!this.batch) return;
          const mutations = this.batch;
          this.batch = false;
          this.update(mutations);
        }
        emitMount(blot) {
          this.emitter.emit(emitter_default.events.SCROLL_BLOT_MOUNT, blot);
        }
        emitUnmount(blot) {
          this.emitter.emit(emitter_default.events.SCROLL_BLOT_UNMOUNT, blot);
        }
        emitEmbedUpdate(blot, change) {
          this.emitter.emit(emitter_default.events.SCROLL_EMBED_UPDATE, blot, change);
        }
        deleteAt(index, length) {
          const [first, offset] = this.line(index);
          const [last] = this.line(index + length);
          super.deleteAt(index, length);
          if (last != null && first !== last && offset > 0) {
            if (first instanceof BlockEmbed || last instanceof BlockEmbed) {
              this.optimize();
              return;
            }
            const ref = last.children.head instanceof break_default ? null : last.children.head;
            first.moveChildren(last, ref);
            first.remove();
          }
          this.optimize();
        }
        enable() {
          let enabled = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : true;
          this.domNode.setAttribute("contenteditable", enabled ? "true" : "false");
        }
        formatAt(index, length, format, value) {
          super.formatAt(index, length, format, value);
          this.optimize();
        }
        insertAt(index, value, def) {
          if (index >= this.length()) {
            if (def == null || this.scroll.query(value, Scope.BLOCK) == null) {
              const blot = this.scroll.create(this.statics.defaultChild.blotName);
              this.appendChild(blot);
              if (def == null && value.endsWith("\n")) {
                blot.insertAt(0, value.slice(0, -1), def);
              } else {
                blot.insertAt(0, value, def);
              }
            } else {
              const embed = this.scroll.create(value, def);
              this.appendChild(embed);
            }
          } else {
            super.insertAt(index, value, def);
          }
          this.optimize();
        }
        insertBefore(blot, ref) {
          if (blot.statics.scope === Scope.INLINE_BLOT) {
            const wrapper = this.scroll.create(this.statics.defaultChild.blotName);
            wrapper.appendChild(blot);
            super.insertBefore(wrapper, ref);
          } else {
            super.insertBefore(blot, ref);
          }
        }
        insertContents(index, delta) {
          const renderBlocks = this.deltaToRenderBlocks(delta.concat(new import_quill_delta4.default().insert("\n")));
          const last = renderBlocks.pop();
          if (last == null) return;
          this.batchStart();
          const first = renderBlocks.shift();
          if (first) {
            const shouldInsertNewlineChar = first.type === "block" && (first.delta.length() === 0 || !this.descendant(BlockEmbed, index)[0] && index < this.length());
            const delta2 = first.type === "block" ? first.delta : new import_quill_delta4.default().insert({
              [first.key]: first.value
            });
            insertInlineContents(this, index, delta2);
            const newlineCharLength = first.type === "block" ? 1 : 0;
            const lineEndIndex = index + delta2.length() + newlineCharLength;
            if (shouldInsertNewlineChar) {
              this.insertAt(lineEndIndex - 1, "\n");
            }
            const formats = bubbleFormats(this.line(index)[0]);
            const attributes = import_quill_delta4.AttributeMap.diff(formats, first.attributes) || {};
            Object.keys(attributes).forEach((name) => {
              this.formatAt(lineEndIndex - 1, 1, name, attributes[name]);
            });
            index = lineEndIndex;
          }
          let [refBlot, refBlotOffset] = this.children.find(index);
          if (renderBlocks.length) {
            if (refBlot) {
              refBlot = refBlot.split(refBlotOffset);
              refBlotOffset = 0;
            }
            renderBlocks.forEach((renderBlock) => {
              if (renderBlock.type === "block") {
                const block = this.createBlock(renderBlock.attributes, refBlot || void 0);
                insertInlineContents(block, 0, renderBlock.delta);
              } else {
                const blockEmbed = this.create(renderBlock.key, renderBlock.value);
                this.insertBefore(blockEmbed, refBlot || void 0);
                Object.keys(renderBlock.attributes).forEach((name) => {
                  blockEmbed.format(name, renderBlock.attributes[name]);
                });
              }
            });
          }
          if (last.type === "block" && last.delta.length()) {
            const offset = refBlot ? refBlot.offset(refBlot.scroll) + refBlotOffset : this.length();
            insertInlineContents(this, offset, last.delta);
          }
          this.batchEnd();
          this.optimize();
        }
        isEnabled() {
          return this.domNode.getAttribute("contenteditable") === "true";
        }
        leaf(index) {
          const last = this.path(index).pop();
          if (!last) {
            return [null, -1];
          }
          const [blot, offset] = last;
          return blot instanceof LeafBlot$1 ? [blot, offset] : [null, -1];
        }
        line(index) {
          if (index === this.length()) {
            return this.line(index - 1);
          }
          return this.descendant(isLine, index);
        }
        lines() {
          let index = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : 0;
          let length = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : Number.MAX_VALUE;
          const getLines = (blot, blotIndex, blotLength) => {
            let lines = [];
            let lengthLeft = blotLength;
            blot.children.forEachAt(blotIndex, blotLength, (child, childIndex, childLength) => {
              if (isLine(child)) {
                lines.push(child);
              } else if (child instanceof ContainerBlot$1) {
                lines = lines.concat(getLines(child, childIndex, lengthLeft));
              }
              lengthLeft -= childLength;
            });
            return lines;
          };
          return getLines(this, index, length);
        }
        optimize() {
          let mutations = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : [];
          let context = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : {};
          if (this.batch) return;
          super.optimize(mutations, context);
          if (mutations.length > 0) {
            this.emitter.emit(emitter_default.events.SCROLL_OPTIMIZE, mutations, context);
          }
        }
        path(index) {
          return super.path(index).slice(1);
        }
        remove() {
        }
        update(mutations) {
          if (this.batch) {
            if (Array.isArray(mutations)) {
              this.batch = this.batch.concat(mutations);
            }
            return;
          }
          let source = emitter_default.sources.USER;
          if (typeof mutations === "string") {
            source = mutations;
          }
          if (!Array.isArray(mutations)) {
            mutations = this.observer.takeRecords();
          }
          mutations = mutations.filter((_ref2) => {
            let {
              target
            } = _ref2;
            const blot = this.find(target, true);
            return blot && !isUpdatable(blot);
          });
          if (mutations.length > 0) {
            this.emitter.emit(emitter_default.events.SCROLL_BEFORE_UPDATE, source, mutations);
          }
          super.update(mutations.concat([]));
          if (mutations.length > 0) {
            this.emitter.emit(emitter_default.events.SCROLL_UPDATE, source, mutations);
          }
        }
        updateEmbedAt(index, key, change) {
          const [blot] = this.descendant((b) => b instanceof BlockEmbed, index);
          if (blot && blot.statics.blotName === key && isUpdatable(blot)) {
            blot.updateContent(change);
          }
        }
        handleDragStart(event) {
          event.preventDefault();
        }
        deltaToRenderBlocks(delta) {
          const renderBlocks = [];
          let currentBlockDelta = new import_quill_delta4.default();
          delta.forEach((op) => {
            const insert = op?.insert;
            if (!insert) return;
            if (typeof insert === "string") {
              const splitted = insert.split("\n");
              splitted.slice(0, -1).forEach((text) => {
                currentBlockDelta.insert(text, op.attributes);
                renderBlocks.push({
                  type: "block",
                  delta: currentBlockDelta,
                  attributes: op.attributes ?? {}
                });
                currentBlockDelta = new import_quill_delta4.default();
              });
              const last = splitted[splitted.length - 1];
              if (last) {
                currentBlockDelta.insert(last, op.attributes);
              }
            } else {
              const key = Object.keys(insert)[0];
              if (!key) return;
              if (this.query(key, Scope.INLINE)) {
                currentBlockDelta.push(op);
              } else {
                if (currentBlockDelta.length()) {
                  renderBlocks.push({
                    type: "block",
                    delta: currentBlockDelta,
                    attributes: {}
                  });
                }
                currentBlockDelta = new import_quill_delta4.default();
                renderBlocks.push({
                  type: "blockEmbed",
                  key,
                  value: insert[key],
                  attributes: op.attributes ?? {}
                });
              }
            }
          });
          if (currentBlockDelta.length()) {
            renderBlocks.push({
              type: "block",
              delta: currentBlockDelta,
              attributes: {}
            });
          }
          return renderBlocks;
        }
        createBlock(attributes, refBlot) {
          let blotName;
          const formats = {};
          Object.entries(attributes).forEach((_ref3) => {
            let [key, value] = _ref3;
            const isBlockBlot = this.query(key, Scope.BLOCK & Scope.BLOT) != null;
            if (isBlockBlot) {
              blotName = key;
            } else {
              formats[key] = value;
            }
          });
          const block = this.create(blotName || this.statics.defaultChild.blotName, blotName ? attributes[blotName] : void 0);
          this.insertBefore(block, refBlot || void 0);
          const length = block.length();
          Object.entries(formats).forEach((_ref4) => {
            let [key, value] = _ref4;
            block.formatAt(0, length, key, value);
          });
          return block;
        }
      };
      scroll_default = Scroll;
    }
  });

  // node_modules/quill/formats/align.js
  var config, AlignAttribute, AlignClass, AlignStyle;
  var init_align = __esm({
    "node_modules/quill/formats/align.js"() {
      init_parchment();
      config = {
        scope: Scope.BLOCK,
        whitelist: ["right", "center", "justify"]
      };
      AlignAttribute = new Attributor("align", "align", config);
      AlignClass = new ClassAttributor$1("align", "ql-align", config);
      AlignStyle = new StyleAttributor$1("align", "text-align", config);
    }
  });

  // node_modules/quill/formats/color.js
  var ColorAttributor, ColorClass, ColorStyle;
  var init_color = __esm({
    "node_modules/quill/formats/color.js"() {
      init_parchment();
      ColorAttributor = class extends StyleAttributor$1 {
        value(domNode) {
          let value = super.value(domNode);
          if (!value.startsWith("rgb(")) return value;
          value = value.replace(/^[^\d]+/, "").replace(/[^\d]+$/, "");
          const hex = value.split(",").map((component) => `00${parseInt(component, 10).toString(16)}`.slice(-2)).join("");
          return `#${hex}`;
        }
      };
      ColorClass = new ClassAttributor$1("color", "ql-color", {
        scope: Scope.INLINE
      });
      ColorStyle = new ColorAttributor("color", "color", {
        scope: Scope.INLINE
      });
    }
  });

  // node_modules/quill/formats/background.js
  var BackgroundClass, BackgroundStyle;
  var init_background = __esm({
    "node_modules/quill/formats/background.js"() {
      init_parchment();
      init_color();
      BackgroundClass = new ClassAttributor$1("background", "ql-bg", {
        scope: Scope.INLINE
      });
      BackgroundStyle = new ColorAttributor("background", "background-color", {
        scope: Scope.INLINE
      });
    }
  });

  // node_modules/quill/formats/code.js
  var CodeBlockContainer, CodeBlock, Code;
  var init_code = __esm({
    "node_modules/quill/formats/code.js"() {
      init_block();
      init_break();
      init_cursor();
      init_inline();
      init_text();
      init_container();
      init_quill();
      CodeBlockContainer = class extends container_default {
        static create(value) {
          const domNode = super.create(value);
          domNode.setAttribute("spellcheck", "false");
          return domNode;
        }
        code(index, length) {
          return this.children.map((child) => child.length() <= 1 ? "" : child.domNode.innerText).join("\n").slice(index, index + length);
        }
        html(index, length) {
          return `<pre>
${escapeText(this.code(index, length))}
</pre>`;
        }
      };
      CodeBlock = class extends Block {
        static TAB = "  ";
        static register() {
          Quill.register(CodeBlockContainer);
        }
      };
      Code = class extends inline_default {
      };
      Code.blotName = "code";
      Code.tagName = "CODE";
      CodeBlock.blotName = "code-block";
      CodeBlock.className = "ql-code-block";
      CodeBlock.tagName = "DIV";
      CodeBlockContainer.blotName = "code-block-container";
      CodeBlockContainer.className = "ql-code-block-container";
      CodeBlockContainer.tagName = "DIV";
      CodeBlockContainer.allowedChildren = [CodeBlock];
      CodeBlock.allowedChildren = [Text2, break_default, cursor_default];
      CodeBlock.requiredContainer = CodeBlockContainer;
    }
  });

  // node_modules/quill/formats/direction.js
  var config2, DirectionAttribute, DirectionClass, DirectionStyle;
  var init_direction = __esm({
    "node_modules/quill/formats/direction.js"() {
      init_parchment();
      config2 = {
        scope: Scope.BLOCK,
        whitelist: ["rtl"]
      };
      DirectionAttribute = new Attributor("direction", "dir", config2);
      DirectionClass = new ClassAttributor$1("direction", "ql-direction", config2);
      DirectionStyle = new StyleAttributor$1("direction", "direction", config2);
    }
  });

  // node_modules/quill/formats/font.js
  var config3, FontClass, FontStyleAttributor, FontStyle;
  var init_font = __esm({
    "node_modules/quill/formats/font.js"() {
      init_parchment();
      config3 = {
        scope: Scope.INLINE,
        whitelist: ["serif", "monospace"]
      };
      FontClass = new ClassAttributor$1("font", "ql-font", config3);
      FontStyleAttributor = class extends StyleAttributor$1 {
        value(node) {
          return super.value(node).replace(/["']/g, "");
        }
      };
      FontStyle = new FontStyleAttributor("font", "font-family", config3);
    }
  });

  // node_modules/quill/formats/size.js
  var SizeClass, SizeStyle;
  var init_size = __esm({
    "node_modules/quill/formats/size.js"() {
      init_parchment();
      SizeClass = new ClassAttributor$1("size", "ql-size", {
        scope: Scope.INLINE,
        whitelist: ["small", "large", "huge"]
      });
      SizeStyle = new StyleAttributor$1("size", "font-size", {
        scope: Scope.INLINE,
        whitelist: ["10px", "18px", "32px"]
      });
    }
  });

  // node_modules/quill/modules/keyboard.js
  function makeCodeBlockHandler(indent) {
    return {
      key: "Tab",
      shiftKey: !indent,
      format: {
        "code-block": true
      },
      handler(range, _ref) {
        let {
          event
        } = _ref;
        const CodeBlock2 = this.quill.scroll.query("code-block");
        const {
          TAB
        } = CodeBlock2;
        if (range.length === 0 && !event.shiftKey) {
          this.quill.insertText(range.index, TAB, Quill.sources.USER);
          this.quill.setSelection(range.index + TAB.length, Quill.sources.SILENT);
          return;
        }
        const lines = range.length === 0 ? this.quill.getLines(range.index, 1) : this.quill.getLines(range);
        let {
          index,
          length
        } = range;
        lines.forEach((line, i) => {
          if (indent) {
            line.insertAt(0, TAB);
            if (i === 0) {
              index += TAB.length;
            } else {
              length += TAB.length;
            }
          } else if (line.domNode.textContent.startsWith(TAB)) {
            line.deleteAt(0, TAB.length);
            if (i === 0) {
              index -= TAB.length;
            } else {
              length -= TAB.length;
            }
          }
        });
        this.quill.update(Quill.sources.USER);
        this.quill.setSelection(index, length, Quill.sources.SILENT);
      }
    };
  }
  function makeEmbedArrowHandler(key, shiftKey) {
    const where = key === "ArrowLeft" ? "prefix" : "suffix";
    return {
      key,
      shiftKey,
      altKey: null,
      [where]: /^$/,
      handler(range) {
        let {
          index
        } = range;
        if (key === "ArrowRight") {
          index += range.length + 1;
        }
        const [leaf] = this.quill.getLeaf(index);
        if (!(leaf instanceof EmbedBlot$1)) return true;
        if (key === "ArrowLeft") {
          if (shiftKey) {
            this.quill.setSelection(range.index - 1, range.length + 1, Quill.sources.USER);
          } else {
            this.quill.setSelection(range.index - 1, Quill.sources.USER);
          }
        } else if (shiftKey) {
          this.quill.setSelection(range.index, range.length + 1, Quill.sources.USER);
        } else {
          this.quill.setSelection(range.index + range.length + 1, Quill.sources.USER);
        }
        return false;
      }
    };
  }
  function makeFormatHandler(format) {
    return {
      key: format[0],
      shortKey: true,
      handler(range, context) {
        this.quill.format(format, !context.format[format], Quill.sources.USER);
      }
    };
  }
  function makeTableArrowHandler(up) {
    return {
      key: up ? "ArrowUp" : "ArrowDown",
      collapsed: true,
      format: ["table"],
      handler(range, context) {
        const key = up ? "prev" : "next";
        const cell = context.line;
        const targetRow = cell.parent[key];
        if (targetRow != null) {
          if (targetRow.statics.blotName === "table-row") {
            let targetCell = targetRow.children.head;
            let cur = cell;
            while (cur.prev != null) {
              cur = cur.prev;
              targetCell = targetCell.next;
            }
            const index = targetCell.offset(this.quill.scroll) + Math.min(context.offset, targetCell.length() - 1);
            this.quill.setSelection(index, 0, Quill.sources.USER);
          }
        } else {
          const targetLine = cell.table()[key];
          if (targetLine != null) {
            if (up) {
              this.quill.setSelection(targetLine.offset(this.quill.scroll) + targetLine.length() - 1, 0, Quill.sources.USER);
            } else {
              this.quill.setSelection(targetLine.offset(this.quill.scroll), 0, Quill.sources.USER);
            }
          }
        }
        return false;
      }
    };
  }
  function normalize(binding) {
    if (typeof binding === "string" || typeof binding === "number") {
      binding = {
        key: binding
      };
    } else if (typeof binding === "object") {
      binding = cloneDeep_default(binding);
    } else {
      return null;
    }
    if (binding.shortKey) {
      binding[SHORTKEY] = binding.shortKey;
      delete binding.shortKey;
    }
    return binding;
  }
  function deleteRange(_ref2) {
    let {
      quill,
      range
    } = _ref2;
    const lines = quill.getLines(range);
    let formats = {};
    if (lines.length > 1) {
      const firstFormats = lines[0].formats();
      const lastFormats = lines[lines.length - 1].formats();
      formats = import_quill_delta5.AttributeMap.diff(lastFormats, firstFormats) || {};
    }
    quill.deleteText(range, Quill.sources.USER);
    if (Object.keys(formats).length > 0) {
      quill.formatLine(range.index, 1, formats, Quill.sources.USER);
    }
    quill.setSelection(range.index, Quill.sources.SILENT);
  }
  function tableSide(_table, row, cell, offset) {
    if (row.prev == null && row.next == null) {
      if (cell.prev == null && cell.next == null) {
        return offset === 0 ? -1 : 1;
      }
      return cell.prev == null ? -1 : 1;
    }
    if (row.prev == null) {
      return -1;
    }
    if (row.next == null) {
      return 1;
    }
    return null;
  }
  var import_quill_delta5, debug5, SHORTKEY, Keyboard, defaultOptions;
  var init_keyboard = __esm({
    "node_modules/quill/modules/keyboard.js"() {
      init_lodash();
      import_quill_delta5 = __toESM(require_Delta(), 1);
      init_parchment();
      init_quill();
      init_logger();
      init_module();
      debug5 = logger_default("quill:keyboard");
      SHORTKEY = /Mac/i.test(navigator.platform) ? "metaKey" : "ctrlKey";
      Keyboard = class _Keyboard extends module_default2 {
        static match(evt, binding) {
          if (["altKey", "ctrlKey", "metaKey", "shiftKey"].some((key) => {
            return !!binding[key] !== evt[key] && binding[key] !== null;
          })) {
            return false;
          }
          return binding.key === evt.key || binding.key === evt.which;
        }
        constructor(quill, options) {
          super(quill, options);
          this.bindings = {};
          Object.keys(this.options.bindings).forEach((name) => {
            if (this.options.bindings[name]) {
              this.addBinding(this.options.bindings[name]);
            }
          });
          this.addBinding({
            key: "Enter",
            shiftKey: null
          }, this.handleEnter);
          this.addBinding({
            key: "Enter",
            metaKey: null,
            ctrlKey: null,
            altKey: null
          }, () => {
          });
          if (/Firefox/i.test(navigator.userAgent)) {
            this.addBinding({
              key: "Backspace"
            }, {
              collapsed: true
            }, this.handleBackspace);
            this.addBinding({
              key: "Delete"
            }, {
              collapsed: true
            }, this.handleDelete);
          } else {
            this.addBinding({
              key: "Backspace"
            }, {
              collapsed: true,
              prefix: /^.?$/
            }, this.handleBackspace);
            this.addBinding({
              key: "Delete"
            }, {
              collapsed: true,
              suffix: /^.?$/
            }, this.handleDelete);
          }
          this.addBinding({
            key: "Backspace"
          }, {
            collapsed: false
          }, this.handleDeleteRange);
          this.addBinding({
            key: "Delete"
          }, {
            collapsed: false
          }, this.handleDeleteRange);
          this.addBinding({
            key: "Backspace",
            altKey: null,
            ctrlKey: null,
            metaKey: null,
            shiftKey: null
          }, {
            collapsed: true,
            offset: 0
          }, this.handleBackspace);
          this.listen();
        }
        addBinding(keyBinding) {
          let context = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : {};
          let handler4 = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : {};
          const binding = normalize(keyBinding);
          if (binding == null) {
            debug5.warn("Attempted to add invalid keyboard binding", binding);
            return;
          }
          if (typeof context === "function") {
            context = {
              handler: context
            };
          }
          if (typeof handler4 === "function") {
            handler4 = {
              handler: handler4
            };
          }
          const keys2 = Array.isArray(binding.key) ? binding.key : [binding.key];
          keys2.forEach((key) => {
            const singleBinding = {
              ...binding,
              key,
              ...context,
              ...handler4
            };
            this.bindings[singleBinding.key] = this.bindings[singleBinding.key] || [];
            this.bindings[singleBinding.key].push(singleBinding);
          });
        }
        listen() {
          this.quill.root.addEventListener("keydown", (evt) => {
            if (evt.defaultPrevented || evt.isComposing) return;
            const isComposing = evt.keyCode === 229 && (evt.key === "Enter" || evt.key === "Backspace");
            if (isComposing) return;
            const bindings = (this.bindings[evt.key] || []).concat(this.bindings[evt.which] || []);
            const matches = bindings.filter((binding) => _Keyboard.match(evt, binding));
            if (matches.length === 0) return;
            const blot = Quill.find(evt.target, true);
            if (blot && blot.scroll !== this.quill.scroll) return;
            const range = this.quill.getSelection();
            if (range == null || !this.quill.hasFocus()) return;
            const [line, offset] = this.quill.getLine(range.index);
            const [leafStart, offsetStart] = this.quill.getLeaf(range.index);
            const [leafEnd, offsetEnd] = range.length === 0 ? [leafStart, offsetStart] : this.quill.getLeaf(range.index + range.length);
            const prefixText = leafStart instanceof TextBlot$1 ? leafStart.value().slice(0, offsetStart) : "";
            const suffixText = leafEnd instanceof TextBlot$1 ? leafEnd.value().slice(offsetEnd) : "";
            const curContext = {
              collapsed: range.length === 0,
              // @ts-expect-error Fix me later
              empty: range.length === 0 && line.length() <= 1,
              format: this.quill.getFormat(range),
              line,
              offset,
              prefix: prefixText,
              suffix: suffixText,
              event: evt
            };
            const prevented = matches.some((binding) => {
              if (binding.collapsed != null && binding.collapsed !== curContext.collapsed) {
                return false;
              }
              if (binding.empty != null && binding.empty !== curContext.empty) {
                return false;
              }
              if (binding.offset != null && binding.offset !== curContext.offset) {
                return false;
              }
              if (Array.isArray(binding.format)) {
                if (binding.format.every((name) => curContext.format[name] == null)) {
                  return false;
                }
              } else if (typeof binding.format === "object") {
                if (!Object.keys(binding.format).every((name) => {
                  if (binding.format[name] === true) return curContext.format[name] != null;
                  if (binding.format[name] === false) return curContext.format[name] == null;
                  return isEqual_default(binding.format[name], curContext.format[name]);
                })) {
                  return false;
                }
              }
              if (binding.prefix != null && !binding.prefix.test(curContext.prefix)) {
                return false;
              }
              if (binding.suffix != null && !binding.suffix.test(curContext.suffix)) {
                return false;
              }
              return binding.handler.call(this, range, curContext, binding) !== true;
            });
            if (prevented) {
              evt.preventDefault();
            }
          });
        }
        handleBackspace(range, context) {
          const length = /[\uD800-\uDBFF][\uDC00-\uDFFF]$/.test(context.prefix) ? 2 : 1;
          if (range.index === 0 || this.quill.getLength() <= 1) return;
          let formats = {};
          const [line] = this.quill.getLine(range.index);
          let delta = new import_quill_delta5.default().retain(range.index - length).delete(length);
          if (context.offset === 0) {
            const [prev] = this.quill.getLine(range.index - 1);
            if (prev) {
              const isPrevLineEmpty = prev.statics.blotName === "block" && prev.length() <= 1;
              if (!isPrevLineEmpty) {
                const curFormats = line.formats();
                const prevFormats = this.quill.getFormat(range.index - 1, 1);
                formats = import_quill_delta5.AttributeMap.diff(curFormats, prevFormats) || {};
                if (Object.keys(formats).length > 0) {
                  const formatDelta = new import_quill_delta5.default().retain(range.index + line.length() - 2).retain(1, formats);
                  delta = delta.compose(formatDelta);
                }
              }
            }
          }
          this.quill.updateContents(delta, Quill.sources.USER);
          this.quill.focus();
        }
        handleDelete(range, context) {
          const length = /^[\uD800-\uDBFF][\uDC00-\uDFFF]/.test(context.suffix) ? 2 : 1;
          if (range.index >= this.quill.getLength() - length) return;
          let formats = {};
          const [line] = this.quill.getLine(range.index);
          let delta = new import_quill_delta5.default().retain(range.index).delete(length);
          if (context.offset >= line.length() - 1) {
            const [next] = this.quill.getLine(range.index + 1);
            if (next) {
              const curFormats = line.formats();
              const nextFormats = this.quill.getFormat(range.index, 1);
              formats = import_quill_delta5.AttributeMap.diff(curFormats, nextFormats) || {};
              if (Object.keys(formats).length > 0) {
                delta = delta.retain(next.length() - 1).retain(1, formats);
              }
            }
          }
          this.quill.updateContents(delta, Quill.sources.USER);
          this.quill.focus();
        }
        handleDeleteRange(range) {
          deleteRange({
            range,
            quill: this.quill
          });
          this.quill.focus();
        }
        handleEnter(range, context) {
          const lineFormats = Object.keys(context.format).reduce((formats, format) => {
            if (this.quill.scroll.query(format, Scope.BLOCK) && !Array.isArray(context.format[format])) {
              formats[format] = context.format[format];
            }
            return formats;
          }, {});
          const delta = new import_quill_delta5.default().retain(range.index).delete(range.length).insert("\n", lineFormats);
          this.quill.updateContents(delta, Quill.sources.USER);
          this.quill.setSelection(range.index + 1, Quill.sources.SILENT);
          this.quill.focus();
        }
      };
      defaultOptions = {
        bindings: {
          bold: makeFormatHandler("bold"),
          italic: makeFormatHandler("italic"),
          underline: makeFormatHandler("underline"),
          indent: {
            // highlight tab or tab at beginning of list, indent or blockquote
            key: "Tab",
            format: ["blockquote", "indent", "list"],
            handler(range, context) {
              if (context.collapsed && context.offset !== 0) return true;
              this.quill.format("indent", "+1", Quill.sources.USER);
              return false;
            }
          },
          outdent: {
            key: "Tab",
            shiftKey: true,
            format: ["blockquote", "indent", "list"],
            // highlight tab or tab at beginning of list, indent or blockquote
            handler(range, context) {
              if (context.collapsed && context.offset !== 0) return true;
              this.quill.format("indent", "-1", Quill.sources.USER);
              return false;
            }
          },
          "outdent backspace": {
            key: "Backspace",
            collapsed: true,
            shiftKey: null,
            metaKey: null,
            ctrlKey: null,
            altKey: null,
            format: ["indent", "list"],
            offset: 0,
            handler(range, context) {
              if (context.format.indent != null) {
                this.quill.format("indent", "-1", Quill.sources.USER);
              } else if (context.format.list != null) {
                this.quill.format("list", false, Quill.sources.USER);
              }
            }
          },
          "indent code-block": makeCodeBlockHandler(true),
          "outdent code-block": makeCodeBlockHandler(false),
          "remove tab": {
            key: "Tab",
            shiftKey: true,
            collapsed: true,
            prefix: /\t$/,
            handler(range) {
              this.quill.deleteText(range.index - 1, 1, Quill.sources.USER);
            }
          },
          tab: {
            key: "Tab",
            handler(range, context) {
              if (context.format.table) return true;
              this.quill.history.cutoff();
              const delta = new import_quill_delta5.default().retain(range.index).delete(range.length).insert("	");
              this.quill.updateContents(delta, Quill.sources.USER);
              this.quill.history.cutoff();
              this.quill.setSelection(range.index + 1, Quill.sources.SILENT);
              return false;
            }
          },
          "blockquote empty enter": {
            key: "Enter",
            collapsed: true,
            format: ["blockquote"],
            empty: true,
            handler() {
              this.quill.format("blockquote", false, Quill.sources.USER);
            }
          },
          "list empty enter": {
            key: "Enter",
            collapsed: true,
            format: ["list"],
            empty: true,
            handler(range, context) {
              const formats = {
                list: false
              };
              if (context.format.indent) {
                formats.indent = false;
              }
              this.quill.formatLine(range.index, range.length, formats, Quill.sources.USER);
            }
          },
          "checklist enter": {
            key: "Enter",
            collapsed: true,
            format: {
              list: "checked"
            },
            handler(range) {
              const [line, offset] = this.quill.getLine(range.index);
              const formats = {
                // @ts-expect-error Fix me later
                ...line.formats(),
                list: "checked"
              };
              const delta = new import_quill_delta5.default().retain(range.index).insert("\n", formats).retain(line.length() - offset - 1).retain(1, {
                list: "unchecked"
              });
              this.quill.updateContents(delta, Quill.sources.USER);
              this.quill.setSelection(range.index + 1, Quill.sources.SILENT);
              this.quill.scrollSelectionIntoView();
            }
          },
          "header enter": {
            key: "Enter",
            collapsed: true,
            format: ["header"],
            suffix: /^$/,
            handler(range, context) {
              const [line, offset] = this.quill.getLine(range.index);
              const delta = new import_quill_delta5.default().retain(range.index).insert("\n", context.format).retain(line.length() - offset - 1).retain(1, {
                header: null
              });
              this.quill.updateContents(delta, Quill.sources.USER);
              this.quill.setSelection(range.index + 1, Quill.sources.SILENT);
              this.quill.scrollSelectionIntoView();
            }
          },
          "table backspace": {
            key: "Backspace",
            format: ["table"],
            collapsed: true,
            offset: 0,
            handler() {
            }
          },
          "table delete": {
            key: "Delete",
            format: ["table"],
            collapsed: true,
            suffix: /^$/,
            handler() {
            }
          },
          "table enter": {
            key: "Enter",
            shiftKey: null,
            format: ["table"],
            handler(range) {
              const module2 = this.quill.getModule("table");
              if (module2) {
                const [table, row, cell, offset] = module2.getTable(range);
                const shift = tableSide(table, row, cell, offset);
                if (shift == null) return;
                let index = table.offset();
                if (shift < 0) {
                  const delta = new import_quill_delta5.default().retain(index).insert("\n");
                  this.quill.updateContents(delta, Quill.sources.USER);
                  this.quill.setSelection(range.index + 1, range.length, Quill.sources.SILENT);
                } else if (shift > 0) {
                  index += table.length();
                  const delta = new import_quill_delta5.default().retain(index).insert("\n");
                  this.quill.updateContents(delta, Quill.sources.USER);
                  this.quill.setSelection(index, Quill.sources.USER);
                }
              }
            }
          },
          "table tab": {
            key: "Tab",
            shiftKey: null,
            format: ["table"],
            handler(range, context) {
              const {
                event,
                line: cell
              } = context;
              const offset = cell.offset(this.quill.scroll);
              if (event.shiftKey) {
                this.quill.setSelection(offset - 1, Quill.sources.USER);
              } else {
                this.quill.setSelection(offset + cell.length(), Quill.sources.USER);
              }
            }
          },
          "list autofill": {
            key: " ",
            shiftKey: null,
            collapsed: true,
            format: {
              "code-block": false,
              blockquote: false,
              table: false
            },
            prefix: /^\s*?(\d+\.|-|\*|\[ ?\]|\[x\])$/,
            handler(range, context) {
              if (this.quill.scroll.query("list") == null) return true;
              const {
                length
              } = context.prefix;
              const [line, offset] = this.quill.getLine(range.index);
              if (offset > length) return true;
              let value;
              switch (context.prefix.trim()) {
                case "[]":
                case "[ ]":
                  value = "unchecked";
                  break;
                case "[x]":
                  value = "checked";
                  break;
                case "-":
                case "*":
                  value = "bullet";
                  break;
                default:
                  value = "ordered";
              }
              this.quill.insertText(range.index, " ", Quill.sources.USER);
              this.quill.history.cutoff();
              const delta = new import_quill_delta5.default().retain(range.index - offset).delete(length + 1).retain(line.length() - 2 - offset).retain(1, {
                list: value
              });
              this.quill.updateContents(delta, Quill.sources.USER);
              this.quill.history.cutoff();
              this.quill.setSelection(range.index - length, Quill.sources.SILENT);
              return false;
            }
          },
          "code exit": {
            key: "Enter",
            collapsed: true,
            format: ["code-block"],
            prefix: /^$/,
            suffix: /^\s*$/,
            handler(range) {
              const [line, offset] = this.quill.getLine(range.index);
              let numLines = 2;
              let cur = line;
              while (cur != null && cur.length() <= 1 && cur.formats()["code-block"]) {
                cur = cur.prev;
                numLines -= 1;
                if (numLines <= 0) {
                  const delta = new import_quill_delta5.default().retain(range.index + line.length() - offset - 2).retain(1, {
                    "code-block": null
                  }).delete(1);
                  this.quill.updateContents(delta, Quill.sources.USER);
                  this.quill.setSelection(range.index - 1, Quill.sources.SILENT);
                  return false;
                }
              }
              return true;
            }
          },
          "embed left": makeEmbedArrowHandler("ArrowLeft", false),
          "embed left shift": makeEmbedArrowHandler("ArrowLeft", true),
          "embed right": makeEmbedArrowHandler("ArrowRight", false),
          "embed right shift": makeEmbedArrowHandler("ArrowRight", true),
          "table down": makeTableArrowHandler(false),
          "table up": makeTableArrowHandler(true)
        }
      };
      Keyboard.DEFAULTS = defaultOptions;
    }
  });

  // node_modules/quill/modules/normalizeExternalHTML/normalizers/googleDocs.js
  function normalize2(doc) {
    if (doc.querySelector('[id^="docs-internal-guid-"]')) {
      normalizeFontWeight(doc);
      normalizeEmptyLines(doc);
    }
  }
  var normalWeightRegexp, blockTagNames, isBlockElement, normalizeEmptyLines, normalizeFontWeight;
  var init_googleDocs = __esm({
    "node_modules/quill/modules/normalizeExternalHTML/normalizers/googleDocs.js"() {
      normalWeightRegexp = /font-weight:\s*normal/;
      blockTagNames = ["P", "OL", "UL"];
      isBlockElement = (element) => {
        return element && blockTagNames.includes(element.tagName);
      };
      normalizeEmptyLines = (doc) => {
        Array.from(doc.querySelectorAll("br")).filter((br) => isBlockElement(br.previousElementSibling) && isBlockElement(br.nextElementSibling)).forEach((br) => {
          br.parentNode?.removeChild(br);
        });
      };
      normalizeFontWeight = (doc) => {
        Array.from(doc.querySelectorAll('b[style*="font-weight"]')).filter((node) => node.getAttribute("style")?.match(normalWeightRegexp)).forEach((node) => {
          const fragment = doc.createDocumentFragment();
          fragment.append(...node.childNodes);
          node.parentNode?.replaceChild(fragment, node);
        });
      };
    }
  });

  // node_modules/quill/modules/normalizeExternalHTML/normalizers/msWord.js
  function normalize3(doc) {
    if (doc.documentElement.getAttribute("xmlns:w") === "urn:schemas-microsoft-com:office:word") {
      normalizeListItem(doc);
    }
  }
  var ignoreRegexp, idRegexp, indentRegexp, parseListItem, normalizeListItem;
  var init_msWord = __esm({
    "node_modules/quill/modules/normalizeExternalHTML/normalizers/msWord.js"() {
      ignoreRegexp = /\bmso-list:[^;]*ignore/i;
      idRegexp = /\bmso-list:[^;]*\bl(\d+)/i;
      indentRegexp = /\bmso-list:[^;]*\blevel(\d+)/i;
      parseListItem = (element, html) => {
        const style = element.getAttribute("style");
        const idMatch = style?.match(idRegexp);
        if (!idMatch) {
          return null;
        }
        const id = Number(idMatch[1]);
        const indentMatch = style?.match(indentRegexp);
        const indent = indentMatch ? Number(indentMatch[1]) : 1;
        const typeRegexp = new RegExp(`@list l${id}:level${indent}\\s*\\{[^\\}]*mso-level-number-format:\\s*([\\w-]+)`, "i");
        const typeMatch = html.match(typeRegexp);
        const type = typeMatch && typeMatch[1] === "bullet" ? "bullet" : "ordered";
        return {
          id,
          indent,
          type,
          element
        };
      };
      normalizeListItem = (doc) => {
        const msoList = Array.from(doc.querySelectorAll("[style*=mso-list]"));
        const ignored = [];
        const others = [];
        msoList.forEach((node) => {
          const shouldIgnore = (node.getAttribute("style") || "").match(ignoreRegexp);
          if (shouldIgnore) {
            ignored.push(node);
          } else {
            others.push(node);
          }
        });
        ignored.forEach((node) => node.parentNode?.removeChild(node));
        const html = doc.documentElement.innerHTML;
        const listItems = others.map((element) => parseListItem(element, html)).filter((parsed) => parsed);
        while (listItems.length) {
          const childListItems = [];
          let current = listItems.shift();
          while (current) {
            childListItems.push(current);
            current = listItems.length && listItems[0]?.element === current.element.nextElementSibling && // Different id means the next item doesn't belong to this group.
            listItems[0].id === current.id ? listItems.shift() : null;
          }
          const ul = document.createElement("ul");
          childListItems.forEach((listItem) => {
            const li = document.createElement("li");
            li.setAttribute("data-list", listItem.type);
            if (listItem.indent > 1) {
              li.setAttribute("class", `ql-indent-${listItem.indent - 1}`);
            }
            li.innerHTML = listItem.element.innerHTML;
            ul.appendChild(li);
          });
          const element = childListItems[0]?.element;
          const {
            parentNode
          } = element ?? {};
          if (element) {
            parentNode?.replaceChild(ul, element);
          }
          childListItems.slice(1).forEach((_ref) => {
            let {
              element: e
            } = _ref;
            parentNode?.removeChild(e);
          });
        }
      };
    }
  });

  // node_modules/quill/modules/normalizeExternalHTML/index.js
  var NORMALIZERS, normalizeExternalHTML, normalizeExternalHTML_default;
  var init_normalizeExternalHTML = __esm({
    "node_modules/quill/modules/normalizeExternalHTML/index.js"() {
      init_googleDocs();
      init_msWord();
      NORMALIZERS = [normalize3, normalize2];
      normalizeExternalHTML = (doc) => {
        if (doc.documentElement) {
          NORMALIZERS.forEach((normalize4) => {
            normalize4(doc);
          });
        }
      };
      normalizeExternalHTML_default = normalizeExternalHTML;
    }
  });

  // node_modules/quill/modules/clipboard.js
  function applyFormat(delta, format, value, scroll) {
    if (!scroll.query(format)) {
      return delta;
    }
    return delta.reduce((newDelta, op) => {
      if (!op.insert) return newDelta;
      if (op.attributes && op.attributes[format]) {
        return newDelta.push(op);
      }
      const formats = value ? {
        [format]: value
      } : {};
      return newDelta.insert(op.insert, {
        ...formats,
        ...op.attributes
      });
    }, new import_quill_delta6.default());
  }
  function deltaEndsWith(delta, text) {
    let endText = "";
    for (let i = delta.ops.length - 1; i >= 0 && endText.length < text.length; --i) {
      const op = delta.ops[i];
      if (typeof op.insert !== "string") break;
      endText = op.insert + endText;
    }
    return endText.slice(-1 * text.length) === text;
  }
  function isLine2(node, scroll) {
    if (!(node instanceof Element)) return false;
    const match2 = scroll.query(node);
    if (match2 && match2.prototype instanceof EmbedBlot$1) return false;
    return ["address", "article", "blockquote", "canvas", "dd", "div", "dl", "dt", "fieldset", "figcaption", "figure", "footer", "form", "h1", "h2", "h3", "h4", "h5", "h6", "header", "iframe", "li", "main", "nav", "ol", "output", "p", "pre", "section", "table", "td", "tr", "ul", "video"].includes(node.tagName.toLowerCase());
  }
  function isBetweenInlineElements(node, scroll) {
    return node.previousElementSibling && node.nextElementSibling && !isLine2(node.previousElementSibling, scroll) && !isLine2(node.nextElementSibling, scroll);
  }
  function isPre(node) {
    if (node == null) return false;
    if (!preNodes.has(node)) {
      if (node.tagName === "PRE") {
        preNodes.set(node, true);
      } else {
        preNodes.set(node, isPre(node.parentNode));
      }
    }
    return preNodes.get(node);
  }
  function traverse(scroll, node, elementMatchers, textMatchers, nodeMatches) {
    if (node.nodeType === node.TEXT_NODE) {
      return textMatchers.reduce((delta, matcher) => {
        return matcher(node, delta, scroll);
      }, new import_quill_delta6.default());
    }
    if (node.nodeType === node.ELEMENT_NODE) {
      return Array.from(node.childNodes || []).reduce((delta, childNode) => {
        let childrenDelta = traverse(scroll, childNode, elementMatchers, textMatchers, nodeMatches);
        if (childNode.nodeType === node.ELEMENT_NODE) {
          childrenDelta = elementMatchers.reduce((reducedDelta, matcher) => {
            return matcher(childNode, reducedDelta, scroll);
          }, childrenDelta);
          childrenDelta = (nodeMatches.get(childNode) || []).reduce((reducedDelta, matcher) => {
            return matcher(childNode, reducedDelta, scroll);
          }, childrenDelta);
        }
        return delta.concat(childrenDelta);
      }, new import_quill_delta6.default());
    }
    return new import_quill_delta6.default();
  }
  function createMatchAlias(format) {
    return (_node, delta, scroll) => {
      return applyFormat(delta, format, true, scroll);
    };
  }
  function matchAttributor(node, delta, scroll) {
    const attributes = Attributor.keys(node);
    const classes = ClassAttributor$1.keys(node);
    const styles = StyleAttributor$1.keys(node);
    const formats = {};
    attributes.concat(classes).concat(styles).forEach((name) => {
      let attr = scroll.query(name, Scope.ATTRIBUTE);
      if (attr != null) {
        formats[attr.attrName] = attr.value(node);
        if (formats[attr.attrName]) return;
      }
      attr = ATTRIBUTE_ATTRIBUTORS[name];
      if (attr != null && (attr.attrName === name || attr.keyName === name)) {
        formats[attr.attrName] = attr.value(node) || void 0;
      }
      attr = STYLE_ATTRIBUTORS[name];
      if (attr != null && (attr.attrName === name || attr.keyName === name)) {
        attr = STYLE_ATTRIBUTORS[name];
        formats[attr.attrName] = attr.value(node) || void 0;
      }
    });
    return Object.entries(formats).reduce((newDelta, _ref4) => {
      let [name, value] = _ref4;
      return applyFormat(newDelta, name, value, scroll);
    }, delta);
  }
  function matchBlot(node, delta, scroll) {
    const match2 = scroll.query(node);
    if (match2 == null) return delta;
    if (match2.prototype instanceof EmbedBlot$1) {
      const embed = {};
      const value = match2.value(node);
      if (value != null) {
        embed[match2.blotName] = value;
        return new import_quill_delta6.default().insert(embed, match2.formats(node, scroll));
      }
    } else {
      if (match2.prototype instanceof BlockBlot$1 && !deltaEndsWith(delta, "\n")) {
        delta.insert("\n");
      }
      if ("blotName" in match2 && "formats" in match2 && typeof match2.formats === "function") {
        return applyFormat(delta, match2.blotName, match2.formats(node, scroll), scroll);
      }
    }
    return delta;
  }
  function matchBreak(node, delta) {
    if (!deltaEndsWith(delta, "\n")) {
      delta.insert("\n");
    }
    return delta;
  }
  function matchCodeBlock(node, delta, scroll) {
    const match2 = scroll.query("code-block");
    const language = match2 && "formats" in match2 && typeof match2.formats === "function" ? match2.formats(node, scroll) : true;
    return applyFormat(delta, "code-block", language, scroll);
  }
  function matchIgnore() {
    return new import_quill_delta6.default();
  }
  function matchIndent(node, delta, scroll) {
    const match2 = scroll.query(node);
    if (match2 == null || // @ts-expect-error
    match2.blotName !== "list" || !deltaEndsWith(delta, "\n")) {
      return delta;
    }
    let indent = -1;
    let parent = node.parentNode;
    while (parent != null) {
      if (["OL", "UL"].includes(parent.tagName)) {
        indent += 1;
      }
      parent = parent.parentNode;
    }
    if (indent <= 0) return delta;
    return delta.reduce((composed, op) => {
      if (!op.insert) return composed;
      if (op.attributes && typeof op.attributes.indent === "number") {
        return composed.push(op);
      }
      return composed.insert(op.insert, {
        indent,
        ...op.attributes || {}
      });
    }, new import_quill_delta6.default());
  }
  function matchList(node, delta, scroll) {
    const element = node;
    let list = element.tagName === "OL" ? "ordered" : "bullet";
    const checkedAttr = element.getAttribute("data-checked");
    if (checkedAttr) {
      list = checkedAttr === "true" ? "checked" : "unchecked";
    }
    return applyFormat(delta, "list", list, scroll);
  }
  function matchNewline(node, delta, scroll) {
    if (!deltaEndsWith(delta, "\n")) {
      if (isLine2(node, scroll) && (node.childNodes.length > 0 || node instanceof HTMLParagraphElement)) {
        return delta.insert("\n");
      }
      if (delta.length() > 0 && node.nextSibling) {
        let nextSibling = node.nextSibling;
        while (nextSibling != null) {
          if (isLine2(nextSibling, scroll)) {
            return delta.insert("\n");
          }
          const match2 = scroll.query(nextSibling);
          if (match2 && match2.prototype instanceof BlockEmbed) {
            return delta.insert("\n");
          }
          nextSibling = nextSibling.firstChild;
        }
      }
    }
    return delta;
  }
  function matchStyles(node, delta, scroll) {
    const formats = {};
    const style = node.style || {};
    if (style.fontStyle === "italic") {
      formats.italic = true;
    }
    if (style.textDecoration === "underline") {
      formats.underline = true;
    }
    if (style.textDecoration === "line-through") {
      formats.strike = true;
    }
    if (style.fontWeight?.startsWith("bold") || // @ts-expect-error Fix me later
    parseInt(style.fontWeight, 10) >= 700) {
      formats.bold = true;
    }
    delta = Object.entries(formats).reduce((newDelta, _ref5) => {
      let [name, value] = _ref5;
      return applyFormat(newDelta, name, value, scroll);
    }, delta);
    if (parseFloat(style.textIndent || 0) > 0) {
      return new import_quill_delta6.default().insert("	").concat(delta);
    }
    return delta;
  }
  function matchTable(node, delta, scroll) {
    const table = node.parentElement?.tagName === "TABLE" ? node.parentElement : node.parentElement?.parentElement;
    if (table != null) {
      const rows = Array.from(table.querySelectorAll("tr"));
      const row = rows.indexOf(node) + 1;
      return applyFormat(delta, "table", row, scroll);
    }
    return delta;
  }
  function matchText(node, delta, scroll) {
    let text = node.data;
    if (node.parentElement?.tagName === "O:P") {
      return delta.insert(text.trim());
    }
    if (!isPre(node)) {
      if (text.trim().length === 0 && text.includes("\n") && !isBetweenInlineElements(node, scroll)) {
        return delta;
      }
      text = text.replace(/[^\S\u00a0]/g, " ");
      text = text.replace(/ {2,}/g, " ");
      if (node.previousSibling == null && node.parentElement != null && isLine2(node.parentElement, scroll) || node.previousSibling instanceof Element && isLine2(node.previousSibling, scroll)) {
        text = text.replace(/^ /, "");
      }
      if (node.nextSibling == null && node.parentElement != null && isLine2(node.parentElement, scroll) || node.nextSibling instanceof Element && isLine2(node.nextSibling, scroll)) {
        text = text.replace(/ $/, "");
      }
      text = text.replaceAll("\xA0", " ");
    }
    return delta.insert(text);
  }
  var import_quill_delta6, debug6, CLIPBOARD_CONFIG, ATTRIBUTE_ATTRIBUTORS, STYLE_ATTRIBUTORS, Clipboard, preNodes;
  var init_clipboard = __esm({
    "node_modules/quill/modules/clipboard.js"() {
      init_parchment();
      import_quill_delta6 = __toESM(require_Delta(), 1);
      init_block();
      init_logger();
      init_module();
      init_quill();
      init_align();
      init_background();
      init_code();
      init_color();
      init_direction();
      init_font();
      init_size();
      init_keyboard();
      init_normalizeExternalHTML();
      debug6 = logger_default("quill:clipboard");
      CLIPBOARD_CONFIG = [[Node.TEXT_NODE, matchText], [Node.TEXT_NODE, matchNewline], ["br", matchBreak], [Node.ELEMENT_NODE, matchNewline], [Node.ELEMENT_NODE, matchBlot], [Node.ELEMENT_NODE, matchAttributor], [Node.ELEMENT_NODE, matchStyles], ["li", matchIndent], ["ol, ul", matchList], ["pre", matchCodeBlock], ["tr", matchTable], ["b", createMatchAlias("bold")], ["i", createMatchAlias("italic")], ["strike", createMatchAlias("strike")], ["style", matchIgnore]];
      ATTRIBUTE_ATTRIBUTORS = [AlignAttribute, DirectionAttribute].reduce((memo, attr) => {
        memo[attr.keyName] = attr;
        return memo;
      }, {});
      STYLE_ATTRIBUTORS = [AlignStyle, BackgroundStyle, ColorStyle, DirectionStyle, FontStyle, SizeStyle].reduce((memo, attr) => {
        memo[attr.keyName] = attr;
        return memo;
      }, {});
      Clipboard = class extends module_default2 {
        static DEFAULTS = {
          matchers: []
        };
        constructor(quill, options) {
          super(quill, options);
          this.quill.root.addEventListener("copy", (e) => this.onCaptureCopy(e, false));
          this.quill.root.addEventListener("cut", (e) => this.onCaptureCopy(e, true));
          this.quill.root.addEventListener("paste", this.onCapturePaste.bind(this));
          this.matchers = [];
          CLIPBOARD_CONFIG.concat(this.options.matchers ?? []).forEach((_ref) => {
            let [selector, matcher] = _ref;
            this.addMatcher(selector, matcher);
          });
        }
        addMatcher(selector, matcher) {
          this.matchers.push([selector, matcher]);
        }
        convert(_ref2) {
          let {
            html,
            text
          } = _ref2;
          let formats = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : {};
          if (formats[CodeBlock.blotName]) {
            return new import_quill_delta6.default().insert(text || "", {
              [CodeBlock.blotName]: formats[CodeBlock.blotName]
            });
          }
          if (!html) {
            return new import_quill_delta6.default().insert(text || "", formats);
          }
          const delta = this.convertHTML(html);
          if (deltaEndsWith(delta, "\n") && (delta.ops[delta.ops.length - 1].attributes == null || formats.table)) {
            return delta.compose(new import_quill_delta6.default().retain(delta.length() - 1).delete(1));
          }
          return delta;
        }
        normalizeHTML(doc) {
          normalizeExternalHTML_default(doc);
        }
        convertHTML(html) {
          const doc = new DOMParser().parseFromString(html, "text/html");
          this.normalizeHTML(doc);
          const container = doc.body;
          const nodeMatches = /* @__PURE__ */ new WeakMap();
          const [elementMatchers, textMatchers] = this.prepareMatching(container, nodeMatches);
          return traverse(this.quill.scroll, container, elementMatchers, textMatchers, nodeMatches);
        }
        dangerouslyPasteHTML(index, html) {
          let source = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : Quill.sources.API;
          if (typeof index === "string") {
            const delta = this.convert({
              html: index,
              text: ""
            });
            this.quill.setContents(delta, html);
            this.quill.setSelection(0, Quill.sources.SILENT);
          } else {
            const paste = this.convert({
              html,
              text: ""
            });
            this.quill.updateContents(new import_quill_delta6.default().retain(index).concat(paste), source);
            this.quill.setSelection(index + paste.length(), Quill.sources.SILENT);
          }
        }
        onCaptureCopy(e) {
          let isCut = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : false;
          if (e.defaultPrevented) return;
          e.preventDefault();
          const [range] = this.quill.selection.getRange();
          if (range == null) return;
          const {
            html,
            text
          } = this.onCopy(range, isCut);
          e.clipboardData?.setData("text/plain", text);
          e.clipboardData?.setData("text/html", html);
          if (isCut) {
            deleteRange({
              range,
              quill: this.quill
            });
          }
        }
        /*
         * https://www.iana.org/assignments/media-types/text/uri-list
         */
        normalizeURIList(urlList) {
          return urlList.split(/\r?\n/).filter((url) => url[0] !== "#").join("\n");
        }
        onCapturePaste(e) {
          if (e.defaultPrevented || !this.quill.isEnabled()) return;
          e.preventDefault();
          const range = this.quill.getSelection(true);
          if (range == null) return;
          const html = e.clipboardData?.getData("text/html");
          let text = e.clipboardData?.getData("text/plain");
          if (!html && !text) {
            const urlList = e.clipboardData?.getData("text/uri-list");
            if (urlList) {
              text = this.normalizeURIList(urlList);
            }
          }
          const files = Array.from(e.clipboardData?.files || []);
          if (!html && files.length > 0) {
            this.quill.uploader.upload(range, files);
            return;
          }
          if (html && files.length > 0) {
            const doc = new DOMParser().parseFromString(html, "text/html");
            if (doc.body.childElementCount === 1 && doc.body.firstElementChild?.tagName === "IMG") {
              this.quill.uploader.upload(range, files);
              return;
            }
          }
          this.onPaste(range, {
            html,
            text
          });
        }
        onCopy(range) {
          const text = this.quill.getText(range);
          const html = this.quill.getSemanticHTML(range);
          return {
            html,
            text
          };
        }
        onPaste(range, _ref3) {
          let {
            text,
            html
          } = _ref3;
          const formats = this.quill.getFormat(range.index);
          const pastedDelta = this.convert({
            text,
            html
          }, formats);
          debug6.log("onPaste", pastedDelta, {
            text,
            html
          });
          const delta = new import_quill_delta6.default().retain(range.index).delete(range.length).concat(pastedDelta);
          this.quill.updateContents(delta, Quill.sources.USER);
          this.quill.setSelection(delta.length() - range.length, Quill.sources.SILENT);
          this.quill.scrollSelectionIntoView();
        }
        prepareMatching(container, nodeMatches) {
          const elementMatchers = [];
          const textMatchers = [];
          this.matchers.forEach((pair) => {
            const [selector, matcher] = pair;
            switch (selector) {
              case Node.TEXT_NODE:
                textMatchers.push(matcher);
                break;
              case Node.ELEMENT_NODE:
                elementMatchers.push(matcher);
                break;
              default:
                Array.from(container.querySelectorAll(selector)).forEach((node) => {
                  if (nodeMatches.has(node)) {
                    const matches = nodeMatches.get(node);
                    matches?.push(matcher);
                  } else {
                    nodeMatches.set(node, [matcher]);
                  }
                });
                break;
            }
          });
          return [elementMatchers, textMatchers];
        }
      };
      preNodes = /* @__PURE__ */ new WeakMap();
    }
  });

  // node_modules/quill/modules/history.js
  function transformStack(stack, delta) {
    let remoteDelta = delta;
    for (let i = stack.length - 1; i >= 0; i -= 1) {
      const oldItem = stack[i];
      stack[i] = {
        delta: remoteDelta.transform(oldItem.delta, true),
        range: oldItem.range && transformRange(oldItem.range, remoteDelta)
      };
      remoteDelta = oldItem.delta.transform(remoteDelta);
      if (stack[i].delta.length() === 0) {
        stack.splice(i, 1);
      }
    }
  }
  function endsWithNewlineChange(scroll, delta) {
    const lastOp = delta.ops[delta.ops.length - 1];
    if (lastOp == null) return false;
    if (lastOp.insert != null) {
      return typeof lastOp.insert === "string" && lastOp.insert.endsWith("\n");
    }
    if (lastOp.attributes != null) {
      return Object.keys(lastOp.attributes).some((attr) => {
        return scroll.query(attr, Scope.BLOCK) != null;
      });
    }
    return false;
  }
  function getLastChangeIndex(scroll, delta) {
    const deleteLength = delta.reduce((length, op) => {
      return length + (op.delete || 0);
    }, 0);
    let changeIndex = delta.length() - deleteLength;
    if (endsWithNewlineChange(scroll, delta)) {
      changeIndex -= 1;
    }
    return changeIndex;
  }
  function transformRange(range, delta) {
    if (!range) return range;
    const start2 = delta.transformPosition(range.index);
    const end = delta.transformPosition(range.index + range.length);
    return {
      index: start2,
      length: end - start2
    };
  }
  var History;
  var init_history = __esm({
    "node_modules/quill/modules/history.js"() {
      init_parchment();
      init_module();
      init_quill();
      History = class extends module_default2 {
        static DEFAULTS = {
          delay: 1e3,
          maxStack: 100,
          userOnly: false
        };
        lastRecorded = 0;
        ignoreChange = false;
        stack = {
          undo: [],
          redo: []
        };
        currentRange = null;
        constructor(quill, options) {
          super(quill, options);
          this.quill.on(Quill.events.EDITOR_CHANGE, (eventName, value, oldValue, source) => {
            if (eventName === Quill.events.SELECTION_CHANGE) {
              if (value && source !== Quill.sources.SILENT) {
                this.currentRange = value;
              }
            } else if (eventName === Quill.events.TEXT_CHANGE) {
              if (!this.ignoreChange) {
                if (!this.options.userOnly || source === Quill.sources.USER) {
                  this.record(value, oldValue);
                } else {
                  this.transform(value);
                }
              }
              this.currentRange = transformRange(this.currentRange, value);
            }
          });
          this.quill.keyboard.addBinding({
            key: "z",
            shortKey: true
          }, this.undo.bind(this));
          this.quill.keyboard.addBinding({
            key: ["z", "Z"],
            shortKey: true,
            shiftKey: true
          }, this.redo.bind(this));
          if (/Win/i.test(navigator.platform)) {
            this.quill.keyboard.addBinding({
              key: "y",
              shortKey: true
            }, this.redo.bind(this));
          }
          this.quill.root.addEventListener("beforeinput", (event) => {
            if (event.inputType === "historyUndo") {
              this.undo();
              event.preventDefault();
            } else if (event.inputType === "historyRedo") {
              this.redo();
              event.preventDefault();
            }
          });
        }
        change(source, dest) {
          if (this.stack[source].length === 0) return;
          const item = this.stack[source].pop();
          if (!item) return;
          const base = this.quill.getContents();
          const inverseDelta = item.delta.invert(base);
          this.stack[dest].push({
            delta: inverseDelta,
            range: transformRange(item.range, inverseDelta)
          });
          this.lastRecorded = 0;
          this.ignoreChange = true;
          this.quill.updateContents(item.delta, Quill.sources.USER);
          this.ignoreChange = false;
          this.restoreSelection(item);
        }
        clear() {
          this.stack = {
            undo: [],
            redo: []
          };
        }
        cutoff() {
          this.lastRecorded = 0;
        }
        record(changeDelta, oldDelta) {
          if (changeDelta.ops.length === 0) return;
          this.stack.redo = [];
          let undoDelta = changeDelta.invert(oldDelta);
          let undoRange = this.currentRange;
          const timestamp = Date.now();
          if (
            // @ts-expect-error Fix me later
            this.lastRecorded + this.options.delay > timestamp && this.stack.undo.length > 0
          ) {
            const item = this.stack.undo.pop();
            if (item) {
              undoDelta = undoDelta.compose(item.delta);
              undoRange = item.range;
            }
          } else {
            this.lastRecorded = timestamp;
          }
          if (undoDelta.length() === 0) return;
          this.stack.undo.push({
            delta: undoDelta,
            range: undoRange
          });
          if (this.stack.undo.length > this.options.maxStack) {
            this.stack.undo.shift();
          }
        }
        redo() {
          this.change("redo", "undo");
        }
        transform(delta) {
          transformStack(this.stack.undo, delta);
          transformStack(this.stack.redo, delta);
        }
        undo() {
          this.change("undo", "redo");
        }
        restoreSelection(stackItem) {
          if (stackItem.range) {
            this.quill.setSelection(stackItem.range, Quill.sources.USER);
          } else {
            const index = getLastChangeIndex(this.quill.scroll, stackItem.delta);
            this.quill.setSelection(index, Quill.sources.USER);
          }
        }
      };
    }
  });

  // node_modules/quill/modules/uploader.js
  var import_quill_delta7, Uploader, uploader_default;
  var init_uploader = __esm({
    "node_modules/quill/modules/uploader.js"() {
      import_quill_delta7 = __toESM(require_Delta(), 1);
      init_emitter();
      init_module();
      Uploader = class extends module_default2 {
        constructor(quill, options) {
          super(quill, options);
          quill.root.addEventListener("drop", (e) => {
            e.preventDefault();
            let native = null;
            if (document.caretRangeFromPoint) {
              native = document.caretRangeFromPoint(e.clientX, e.clientY);
            } else if (document.caretPositionFromPoint) {
              const position = document.caretPositionFromPoint(e.clientX, e.clientY);
              native = document.createRange();
              native.setStart(position.offsetNode, position.offset);
              native.setEnd(position.offsetNode, position.offset);
            }
            const normalized = native && quill.selection.normalizeNative(native);
            if (normalized) {
              const range = quill.selection.normalizedToRange(normalized);
              if (e.dataTransfer?.files) {
                this.upload(range, e.dataTransfer.files);
              }
            }
          });
        }
        upload(range, files) {
          const uploads = [];
          Array.from(files).forEach((file) => {
            if (file && this.options.mimetypes?.includes(file.type)) {
              uploads.push(file);
            }
          });
          if (uploads.length > 0) {
            this.options.handler.call(this, range, uploads);
          }
        }
      };
      Uploader.DEFAULTS = {
        mimetypes: ["image/png", "image/jpeg"],
        handler(range, files) {
          if (!this.quill.scroll.query("image")) {
            return;
          }
          const promises = files.map((file) => {
            return new Promise((resolve) => {
              const reader = new FileReader();
              reader.onload = () => {
                resolve(reader.result);
              };
              reader.readAsDataURL(file);
            });
          });
          Promise.all(promises).then((images) => {
            const update = images.reduce((delta, image) => {
              return delta.insert({
                image
              });
            }, new import_quill_delta7.default().retain(range.index).delete(range.length));
            this.quill.updateContents(update, emitter_default.sources.USER);
            this.quill.setSelection(range.index + images.length, emitter_default.sources.SILENT);
          });
        }
      };
      uploader_default = Uploader;
    }
  });

  // node_modules/quill/modules/input.js
  function getPlainTextFromInputEvent(event) {
    if (typeof event.data === "string") {
      return event.data;
    }
    if (event.dataTransfer?.types.includes("text/plain")) {
      return event.dataTransfer.getData("text/plain");
    }
    return null;
  }
  var import_quill_delta8, INSERT_TYPES, Input, input_default;
  var init_input = __esm({
    "node_modules/quill/modules/input.js"() {
      import_quill_delta8 = __toESM(require_Delta(), 1);
      init_module();
      init_quill();
      init_keyboard();
      INSERT_TYPES = ["insertText", "insertReplacementText"];
      Input = class extends module_default2 {
        constructor(quill, options) {
          super(quill, options);
          quill.root.addEventListener("beforeinput", (event) => {
            this.handleBeforeInput(event);
          });
          if (!/Android/i.test(navigator.userAgent)) {
            quill.on(Quill.events.COMPOSITION_BEFORE_START, () => {
              this.handleCompositionStart();
            });
          }
        }
        deleteRange(range) {
          deleteRange({
            range,
            quill: this.quill
          });
        }
        replaceText(range) {
          let text = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : "";
          if (range.length === 0) return false;
          if (text) {
            const formats = this.quill.getFormat(range.index, 1);
            this.deleteRange(range);
            this.quill.updateContents(new import_quill_delta8.default().retain(range.index).insert(text, formats), Quill.sources.USER);
          } else {
            this.deleteRange(range);
          }
          this.quill.setSelection(range.index + text.length, 0, Quill.sources.SILENT);
          return true;
        }
        handleBeforeInput(event) {
          if (this.quill.composition.isComposing || event.defaultPrevented || !INSERT_TYPES.includes(event.inputType)) {
            return;
          }
          const staticRange = event.getTargetRanges ? event.getTargetRanges()[0] : null;
          if (!staticRange || staticRange.collapsed === true) {
            return;
          }
          const text = getPlainTextFromInputEvent(event);
          if (text == null) {
            return;
          }
          const normalized = this.quill.selection.normalizeNative(staticRange);
          const range = normalized ? this.quill.selection.normalizedToRange(normalized) : null;
          if (range && this.replaceText(range, text)) {
            event.preventDefault();
          }
        }
        handleCompositionStart() {
          const range = this.quill.getSelection();
          if (range) {
            this.replaceText(range);
          }
        }
      };
      input_default = Input;
    }
  });

  // node_modules/quill/modules/uiNode.js
  var isMac, TTL_FOR_VALID_SELECTION_CHANGE, canMoveCaretBeforeUINode, UINode, uiNode_default;
  var init_uiNode = __esm({
    "node_modules/quill/modules/uiNode.js"() {
      init_parchment();
      init_module();
      init_quill();
      isMac = /Mac/i.test(navigator.platform);
      TTL_FOR_VALID_SELECTION_CHANGE = 100;
      canMoveCaretBeforeUINode = (event) => {
        if (event.key === "ArrowLeft" || event.key === "ArrowRight" || // RTL scripts or moving from the end of the previous line
        event.key === "ArrowUp" || event.key === "ArrowDown" || event.key === "Home") {
          return true;
        }
        if (isMac && event.key === "a" && event.ctrlKey === true) {
          return true;
        }
        return false;
      };
      UINode = class extends module_default2 {
        isListening = false;
        selectionChangeDeadline = 0;
        constructor(quill, options) {
          super(quill, options);
          this.handleArrowKeys();
          this.handleNavigationShortcuts();
        }
        handleArrowKeys() {
          this.quill.keyboard.addBinding({
            key: ["ArrowLeft", "ArrowRight"],
            offset: 0,
            shiftKey: null,
            handler(range, _ref) {
              let {
                line,
                event
              } = _ref;
              if (!(line instanceof ParentBlot$1) || !line.uiNode) {
                return true;
              }
              const isRTL = getComputedStyle(line.domNode)["direction"] === "rtl";
              if (isRTL && event.key !== "ArrowRight" || !isRTL && event.key !== "ArrowLeft") {
                return true;
              }
              this.quill.setSelection(range.index - 1, range.length + (event.shiftKey ? 1 : 0), Quill.sources.USER);
              return false;
            }
          });
        }
        handleNavigationShortcuts() {
          this.quill.root.addEventListener("keydown", (event) => {
            if (!event.defaultPrevented && canMoveCaretBeforeUINode(event)) {
              this.ensureListeningToSelectionChange();
            }
          });
        }
        /**
         * We only listen to the `selectionchange` event when
         * there is an intention of moving the caret to the beginning using shortcuts.
         * This is primarily implemented to prevent infinite loops, as we are changing
         * the selection within the handler of a `selectionchange` event.
         */
        ensureListeningToSelectionChange() {
          this.selectionChangeDeadline = Date.now() + TTL_FOR_VALID_SELECTION_CHANGE;
          if (this.isListening) return;
          this.isListening = true;
          const listener = () => {
            this.isListening = false;
            if (Date.now() <= this.selectionChangeDeadline) {
              this.handleSelectionChange();
            }
          };
          document.addEventListener("selectionchange", listener, {
            once: true
          });
        }
        handleSelectionChange() {
          const selection = document.getSelection();
          if (!selection) return;
          const range = selection.getRangeAt(0);
          if (range.collapsed !== true || range.startOffset !== 0) return;
          const line = this.quill.scroll.find(range.startContainer);
          if (!(line instanceof ParentBlot$1) || !line.uiNode) return;
          const newRange = document.createRange();
          newRange.setStartAfter(line.uiNode);
          newRange.setEndAfter(line.uiNode);
          selection.removeAllRanges();
          selection.addRange(newRange);
        }
      };
      uiNode_default = UINode;
    }
  });

  // node_modules/quill/core.js
  var import_quill_delta9, core_default;
  var init_core = __esm({
    "node_modules/quill/core.js"() {
      init_quill();
      init_block();
      init_break();
      init_container();
      init_cursor();
      init_embed();
      init_inline();
      init_scroll();
      init_text();
      init_clipboard();
      init_history();
      init_keyboard();
      init_uploader();
      import_quill_delta9 = __toESM(require_Delta(), 1);
      init_input();
      init_uiNode();
      init_module();
      Quill.register({
        "blots/block": Block,
        "blots/block/embed": BlockEmbed,
        "blots/break": break_default,
        "blots/container": container_default,
        "blots/cursor": cursor_default,
        "blots/embed": embed_default,
        "blots/inline": inline_default,
        "blots/scroll": scroll_default,
        "blots/text": Text2,
        "modules/clipboard": Clipboard,
        "modules/history": History,
        "modules/keyboard": Keyboard,
        "modules/uploader": uploader_default,
        "modules/input": input_default,
        "modules/uiNode": uiNode_default
      });
      core_default = Quill;
    }
  });

  // node_modules/quill/formats/indent.js
  var IndentAttributor, IndentClass, indent_default;
  var init_indent = __esm({
    "node_modules/quill/formats/indent.js"() {
      init_parchment();
      IndentAttributor = class extends ClassAttributor$1 {
        add(node, value) {
          let normalizedValue = 0;
          if (value === "+1" || value === "-1") {
            const indent = this.value(node) || 0;
            normalizedValue = value === "+1" ? indent + 1 : indent - 1;
          } else if (typeof value === "number") {
            normalizedValue = value;
          }
          if (normalizedValue === 0) {
            this.remove(node);
            return true;
          }
          return super.add(node, normalizedValue.toString());
        }
        canAdd(node, value) {
          return super.canAdd(node, value) || super.canAdd(node, parseInt(value, 10));
        }
        value(node) {
          return parseInt(super.value(node), 10) || void 0;
        }
      };
      IndentClass = new IndentAttributor("indent", "ql-indent", {
        scope: Scope.BLOCK,
        // @ts-expect-error
        whitelist: [1, 2, 3, 4, 5, 6, 7, 8]
      });
      indent_default = IndentClass;
    }
  });

  // node_modules/quill/formats/blockquote.js
  var Blockquote, blockquote_default;
  var init_blockquote = __esm({
    "node_modules/quill/formats/blockquote.js"() {
      init_block();
      Blockquote = class extends Block {
        static blotName = "blockquote";
        static tagName = "blockquote";
      };
      blockquote_default = Blockquote;
    }
  });

  // node_modules/quill/formats/header.js
  var Header, header_default;
  var init_header = __esm({
    "node_modules/quill/formats/header.js"() {
      init_block();
      Header = class extends Block {
        static blotName = "header";
        static tagName = ["H1", "H2", "H3", "H4", "H5", "H6"];
        static formats(domNode) {
          return this.tagName.indexOf(domNode.tagName) + 1;
        }
      };
      header_default = Header;
    }
  });

  // node_modules/quill/formats/list.js
  var ListContainer, ListItem;
  var init_list = __esm({
    "node_modules/quill/formats/list.js"() {
      init_block();
      init_container();
      init_quill();
      ListContainer = class extends container_default {
      };
      ListContainer.blotName = "list-container";
      ListContainer.tagName = "OL";
      ListItem = class extends Block {
        static create(value) {
          const node = super.create();
          node.setAttribute("data-list", value);
          return node;
        }
        static formats(domNode) {
          return domNode.getAttribute("data-list") || void 0;
        }
        static register() {
          Quill.register(ListContainer);
        }
        constructor(scroll, domNode) {
          super(scroll, domNode);
          const ui = domNode.ownerDocument.createElement("span");
          const listEventHandler = (e) => {
            if (!scroll.isEnabled()) return;
            const format = this.statics.formats(domNode, scroll);
            if (format === "checked") {
              this.format("list", "unchecked");
              e.preventDefault();
            } else if (format === "unchecked") {
              this.format("list", "checked");
              e.preventDefault();
            }
          };
          ui.addEventListener("mousedown", listEventHandler);
          ui.addEventListener("touchstart", listEventHandler);
          this.attachUI(ui);
        }
        format(name, value) {
          if (name === this.statics.blotName && value) {
            this.domNode.setAttribute("data-list", value);
          } else {
            super.format(name, value);
          }
        }
      };
      ListItem.blotName = "list";
      ListItem.tagName = "LI";
      ListContainer.allowedChildren = [ListItem];
      ListItem.requiredContainer = ListContainer;
    }
  });

  // node_modules/quill/formats/bold.js
  var Bold, bold_default;
  var init_bold = __esm({
    "node_modules/quill/formats/bold.js"() {
      init_inline();
      Bold = class extends inline_default {
        static blotName = "bold";
        static tagName = ["STRONG", "B"];
        static create() {
          return super.create();
        }
        static formats() {
          return true;
        }
        optimize(context) {
          super.optimize(context);
          if (this.domNode.tagName !== this.statics.tagName[0]) {
            this.replaceWith(this.statics.blotName);
          }
        }
      };
      bold_default = Bold;
    }
  });

  // node_modules/quill/formats/italic.js
  var Italic, italic_default;
  var init_italic = __esm({
    "node_modules/quill/formats/italic.js"() {
      init_bold();
      Italic = class extends bold_default {
        static blotName = "italic";
        static tagName = ["EM", "I"];
      };
      italic_default = Italic;
    }
  });

  // node_modules/quill/formats/link.js
  function sanitize(url, protocols) {
    const anchor = document.createElement("a");
    anchor.href = url;
    const protocol = anchor.href.slice(0, anchor.href.indexOf(":"));
    return protocols.indexOf(protocol) > -1;
  }
  var Link;
  var init_link = __esm({
    "node_modules/quill/formats/link.js"() {
      init_inline();
      Link = class extends inline_default {
        static blotName = "link";
        static tagName = "A";
        static SANITIZED_URL = "about:blank";
        static PROTOCOL_WHITELIST = ["http", "https", "mailto", "tel", "sms"];
        static create(value) {
          const node = super.create(value);
          node.setAttribute("href", this.sanitize(value));
          node.setAttribute("rel", "noopener noreferrer");
          node.setAttribute("target", "_blank");
          return node;
        }
        static formats(domNode) {
          return domNode.getAttribute("href");
        }
        static sanitize(url) {
          return sanitize(url, this.PROTOCOL_WHITELIST) ? url : this.SANITIZED_URL;
        }
        format(name, value) {
          if (name !== this.statics.blotName || !value) {
            super.format(name, value);
          } else {
            this.domNode.setAttribute("href", this.constructor.sanitize(value));
          }
        }
      };
    }
  });

  // node_modules/quill/formats/script.js
  var Script, script_default;
  var init_script = __esm({
    "node_modules/quill/formats/script.js"() {
      init_inline();
      Script = class extends inline_default {
        static blotName = "script";
        static tagName = ["SUB", "SUP"];
        static create(value) {
          if (value === "super") {
            return document.createElement("sup");
          }
          if (value === "sub") {
            return document.createElement("sub");
          }
          return super.create(value);
        }
        static formats(domNode) {
          if (domNode.tagName === "SUB") return "sub";
          if (domNode.tagName === "SUP") return "super";
          return void 0;
        }
      };
      script_default = Script;
    }
  });

  // node_modules/quill/formats/strike.js
  var Strike, strike_default;
  var init_strike = __esm({
    "node_modules/quill/formats/strike.js"() {
      init_bold();
      Strike = class extends bold_default {
        static blotName = "strike";
        static tagName = ["S", "STRIKE"];
      };
      strike_default = Strike;
    }
  });

  // node_modules/quill/formats/underline.js
  var Underline, underline_default;
  var init_underline = __esm({
    "node_modules/quill/formats/underline.js"() {
      init_inline();
      Underline = class extends inline_default {
        static blotName = "underline";
        static tagName = "U";
      };
      underline_default = Underline;
    }
  });

  // node_modules/quill/formats/formula.js
  var Formula, formula_default;
  var init_formula = __esm({
    "node_modules/quill/formats/formula.js"() {
      init_embed();
      Formula = class extends embed_default {
        static blotName = "formula";
        static className = "ql-formula";
        static tagName = "SPAN";
        static create(value) {
          if (window.katex == null) {
            throw new Error("Formula module requires KaTeX.");
          }
          const node = super.create(value);
          if (typeof value === "string") {
            window.katex.render(value, node, {
              throwOnError: false,
              errorColor: "#f00"
            });
            node.setAttribute("data-value", value);
          }
          return node;
        }
        static value(domNode) {
          return domNode.getAttribute("data-value");
        }
        html() {
          const {
            formula
          } = this.value();
          return `<span>${formula}</span>`;
        }
      };
      formula_default = Formula;
    }
  });

  // node_modules/quill/formats/image.js
  var ATTRIBUTES, Image, image_default;
  var init_image = __esm({
    "node_modules/quill/formats/image.js"() {
      init_parchment();
      init_link();
      ATTRIBUTES = ["alt", "height", "width"];
      Image = class extends EmbedBlot$1 {
        static blotName = "image";
        static tagName = "IMG";
        static create(value) {
          const node = super.create(value);
          if (typeof value === "string") {
            node.setAttribute("src", this.sanitize(value));
          }
          return node;
        }
        static formats(domNode) {
          return ATTRIBUTES.reduce((formats, attribute) => {
            if (domNode.hasAttribute(attribute)) {
              formats[attribute] = domNode.getAttribute(attribute);
            }
            return formats;
          }, {});
        }
        static match(url) {
          return /\.(jpe?g|gif|png)$/.test(url) || /^data:image\/.+;base64/.test(url);
        }
        static sanitize(url) {
          return sanitize(url, ["http", "https", "data"]) ? url : "//:0";
        }
        static value(domNode) {
          return domNode.getAttribute("src");
        }
        format(name, value) {
          if (ATTRIBUTES.indexOf(name) > -1) {
            if (value) {
              this.domNode.setAttribute(name, value);
            } else {
              this.domNode.removeAttribute(name);
            }
          } else {
            super.format(name, value);
          }
        }
      };
      image_default = Image;
    }
  });

  // node_modules/quill/formats/video.js
  var ATTRIBUTES2, Video, video_default;
  var init_video = __esm({
    "node_modules/quill/formats/video.js"() {
      init_block();
      init_link();
      ATTRIBUTES2 = ["height", "width"];
      Video = class extends BlockEmbed {
        static blotName = "video";
        static className = "ql-video";
        static tagName = "IFRAME";
        static create(value) {
          const node = super.create(value);
          node.setAttribute("frameborder", "0");
          node.setAttribute("allowfullscreen", "true");
          node.setAttribute("src", this.sanitize(value));
          return node;
        }
        static formats(domNode) {
          return ATTRIBUTES2.reduce((formats, attribute) => {
            if (domNode.hasAttribute(attribute)) {
              formats[attribute] = domNode.getAttribute(attribute);
            }
            return formats;
          }, {});
        }
        static sanitize(url) {
          return Link.sanitize(url);
        }
        static value(domNode) {
          return domNode.getAttribute("src");
        }
        format(name, value) {
          if (ATTRIBUTES2.indexOf(name) > -1) {
            if (value) {
              this.domNode.setAttribute(name, value);
            } else {
              this.domNode.removeAttribute(name);
            }
          } else {
            super.format(name, value);
          }
        }
        html() {
          const {
            video
          } = this.value();
          return `<a href="${video}">${video}</a>`;
        }
      };
      video_default = Video;
    }
  });

  // node_modules/quill/modules/syntax.js
  var import_quill_delta10, TokenAttributor, CodeToken, SyntaxCodeBlock, SyntaxCodeBlockContainer, highlight, Syntax;
  var init_syntax = __esm({
    "node_modules/quill/modules/syntax.js"() {
      import_quill_delta10 = __toESM(require_Delta(), 1);
      init_parchment();
      init_inline();
      init_quill();
      init_module();
      init_block();
      init_break();
      init_cursor();
      init_text();
      init_code();
      init_clipboard();
      TokenAttributor = new ClassAttributor$1("code-token", "hljs", {
        scope: Scope.INLINE
      });
      CodeToken = class _CodeToken extends inline_default {
        static formats(node, scroll) {
          while (node != null && node !== scroll.domNode) {
            if (node.classList && node.classList.contains(CodeBlock.className)) {
              return super.formats(node, scroll);
            }
            node = node.parentNode;
          }
          return void 0;
        }
        constructor(scroll, domNode, value) {
          super(scroll, domNode, value);
          TokenAttributor.add(this.domNode, value);
        }
        format(format, value) {
          if (format !== _CodeToken.blotName) {
            super.format(format, value);
          } else if (value) {
            TokenAttributor.add(this.domNode, value);
          } else {
            TokenAttributor.remove(this.domNode);
            this.domNode.classList.remove(this.statics.className);
          }
        }
        optimize() {
          super.optimize(...arguments);
          if (!TokenAttributor.value(this.domNode)) {
            this.unwrap();
          }
        }
      };
      CodeToken.blotName = "code-token";
      CodeToken.className = "ql-token";
      SyntaxCodeBlock = class extends CodeBlock {
        static create(value) {
          const domNode = super.create(value);
          if (typeof value === "string") {
            domNode.setAttribute("data-language", value);
          }
          return domNode;
        }
        static formats(domNode) {
          return domNode.getAttribute("data-language") || "plain";
        }
        static register() {
        }
        // Syntax module will register
        format(name, value) {
          if (name === this.statics.blotName && value) {
            this.domNode.setAttribute("data-language", value);
          } else {
            super.format(name, value);
          }
        }
        replaceWith(name, value) {
          this.formatAt(0, this.length(), CodeToken.blotName, false);
          return super.replaceWith(name, value);
        }
      };
      SyntaxCodeBlockContainer = class extends CodeBlockContainer {
        attach() {
          super.attach();
          this.forceNext = false;
          this.scroll.emitMount(this);
        }
        format(name, value) {
          if (name === SyntaxCodeBlock.blotName) {
            this.forceNext = true;
            this.children.forEach((child) => {
              child.format(name, value);
            });
          }
        }
        formatAt(index, length, name, value) {
          if (name === SyntaxCodeBlock.blotName) {
            this.forceNext = true;
          }
          super.formatAt(index, length, name, value);
        }
        highlight(highlight2) {
          let forced = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : false;
          if (this.children.head == null) return;
          const nodes = Array.from(this.domNode.childNodes).filter((node) => node !== this.uiNode);
          const text = `${nodes.map((node) => node.textContent).join("\n")}
`;
          const language = SyntaxCodeBlock.formats(this.children.head.domNode);
          if (forced || this.forceNext || this.cachedText !== text) {
            if (text.trim().length > 0 || this.cachedText == null) {
              const oldDelta = this.children.reduce((delta2, child) => {
                return delta2.concat(blockDelta(child, false));
              }, new import_quill_delta10.default());
              const delta = highlight2(text, language);
              oldDelta.diff(delta).reduce((index, _ref) => {
                let {
                  retain,
                  attributes
                } = _ref;
                if (!retain) return index;
                if (attributes) {
                  Object.keys(attributes).forEach((format) => {
                    if ([SyntaxCodeBlock.blotName, CodeToken.blotName].includes(format)) {
                      this.formatAt(index, retain, format, attributes[format]);
                    }
                  });
                }
                return index + retain;
              }, 0);
            }
            this.cachedText = text;
            this.forceNext = false;
          }
        }
        html(index, length) {
          const [codeBlock] = this.children.find(index);
          const language = codeBlock ? SyntaxCodeBlock.formats(codeBlock.domNode) : "plain";
          return `<pre data-language="${language}">
${escapeText(this.code(index, length))}
</pre>`;
        }
        optimize(context) {
          super.optimize(context);
          if (this.parent != null && this.children.head != null && this.uiNode != null) {
            const language = SyntaxCodeBlock.formats(this.children.head.domNode);
            if (language !== this.uiNode.value) {
              this.uiNode.value = language;
            }
          }
        }
      };
      SyntaxCodeBlockContainer.allowedChildren = [SyntaxCodeBlock];
      SyntaxCodeBlock.requiredContainer = SyntaxCodeBlockContainer;
      SyntaxCodeBlock.allowedChildren = [CodeToken, cursor_default, Text2, break_default];
      highlight = (lib, language, text) => {
        if (typeof lib.versionString === "string") {
          const majorVersion = lib.versionString.split(".")[0];
          if (parseInt(majorVersion, 10) >= 11) {
            return lib.highlight(text, {
              language
            }).value;
          }
        }
        return lib.highlight(language, text).value;
      };
      Syntax = class extends module_default2 {
        static register() {
          Quill.register(CodeToken, true);
          Quill.register(SyntaxCodeBlock, true);
          Quill.register(SyntaxCodeBlockContainer, true);
        }
        constructor(quill, options) {
          super(quill, options);
          if (this.options.hljs == null) {
            throw new Error("Syntax module requires highlight.js. Please include the library on the page before Quill.");
          }
          this.languages = this.options.languages.reduce((memo, _ref2) => {
            let {
              key
            } = _ref2;
            memo[key] = true;
            return memo;
          }, {});
          this.highlightBlot = this.highlightBlot.bind(this);
          this.initListener();
          this.initTimer();
        }
        initListener() {
          this.quill.on(Quill.events.SCROLL_BLOT_MOUNT, (blot) => {
            if (!(blot instanceof SyntaxCodeBlockContainer)) return;
            const select = this.quill.root.ownerDocument.createElement("select");
            this.options.languages.forEach((_ref3) => {
              let {
                key,
                label
              } = _ref3;
              const option = select.ownerDocument.createElement("option");
              option.textContent = label;
              option.setAttribute("value", key);
              select.appendChild(option);
            });
            select.addEventListener("change", () => {
              blot.format(SyntaxCodeBlock.blotName, select.value);
              this.quill.root.focus();
              this.highlight(blot, true);
            });
            if (blot.uiNode == null) {
              blot.attachUI(select);
              if (blot.children.head) {
                select.value = SyntaxCodeBlock.formats(blot.children.head.domNode);
              }
            }
          });
        }
        initTimer() {
          let timer = null;
          this.quill.on(Quill.events.SCROLL_OPTIMIZE, () => {
            if (timer) {
              clearTimeout(timer);
            }
            timer = setTimeout(() => {
              this.highlight();
              timer = null;
            }, this.options.interval);
          });
        }
        highlight() {
          let blot = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : null;
          let force = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : false;
          if (this.quill.selection.composing) return;
          this.quill.update(Quill.sources.USER);
          const range = this.quill.getSelection();
          const blots = blot == null ? this.quill.scroll.descendants(SyntaxCodeBlockContainer) : [blot];
          blots.forEach((container) => {
            container.highlight(this.highlightBlot, force);
          });
          this.quill.update(Quill.sources.SILENT);
          if (range != null) {
            this.quill.setSelection(range, Quill.sources.SILENT);
          }
        }
        highlightBlot(text) {
          let language = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : "plain";
          language = this.languages[language] ? language : "plain";
          if (language === "plain") {
            return escapeText(text).split("\n").reduce((delta, line, i) => {
              if (i !== 0) {
                delta.insert("\n", {
                  [CodeBlock.blotName]: language
                });
              }
              return delta.insert(line);
            }, new import_quill_delta10.default());
          }
          const container = this.quill.root.ownerDocument.createElement("div");
          container.classList.add(CodeBlock.className);
          container.innerHTML = highlight(this.options.hljs, language, text);
          return traverse(this.quill.scroll, container, [(node, delta) => {
            const value = TokenAttributor.value(node);
            if (value) {
              return delta.compose(new import_quill_delta10.default().retain(delta.length(), {
                [CodeToken.blotName]: value
              }));
            }
            return delta;
          }], [(node, delta) => {
            return node.data.split("\n").reduce((memo, nodeText, i) => {
              if (i !== 0) memo.insert("\n", {
                [CodeBlock.blotName]: language
              });
              return memo.insert(nodeText);
            }, delta);
          }], /* @__PURE__ */ new WeakMap());
        }
      };
      Syntax.DEFAULTS = {
        hljs: (() => {
          return window.hljs;
        })(),
        interval: 1e3,
        languages: [{
          key: "plain",
          label: "Plain"
        }, {
          key: "bash",
          label: "Bash"
        }, {
          key: "cpp",
          label: "C++"
        }, {
          key: "cs",
          label: "C#"
        }, {
          key: "css",
          label: "CSS"
        }, {
          key: "diff",
          label: "Diff"
        }, {
          key: "xml",
          label: "HTML/XML"
        }, {
          key: "java",
          label: "Java"
        }, {
          key: "javascript",
          label: "JavaScript"
        }, {
          key: "markdown",
          label: "Markdown"
        }, {
          key: "php",
          label: "PHP"
        }, {
          key: "python",
          label: "Python"
        }, {
          key: "ruby",
          label: "Ruby"
        }, {
          key: "sql",
          label: "SQL"
        }]
      };
    }
  });

  // node_modules/quill/formats/table.js
  function tableId() {
    const id = Math.random().toString(36).slice(2, 6);
    return `row-${id}`;
  }
  var TableCell, TableRow, TableBody, TableContainer;
  var init_table = __esm({
    "node_modules/quill/formats/table.js"() {
      init_block();
      init_container();
      TableCell = class _TableCell extends Block {
        static blotName = "table";
        static tagName = "TD";
        static create(value) {
          const node = super.create();
          if (value) {
            node.setAttribute("data-row", value);
          } else {
            node.setAttribute("data-row", tableId());
          }
          return node;
        }
        static formats(domNode) {
          if (domNode.hasAttribute("data-row")) {
            return domNode.getAttribute("data-row");
          }
          return void 0;
        }
        cellOffset() {
          if (this.parent) {
            return this.parent.children.indexOf(this);
          }
          return -1;
        }
        format(name, value) {
          if (name === _TableCell.blotName && value) {
            this.domNode.setAttribute("data-row", value);
          } else {
            super.format(name, value);
          }
        }
        row() {
          return this.parent;
        }
        rowOffset() {
          if (this.row()) {
            return this.row().rowOffset();
          }
          return -1;
        }
        table() {
          return this.row() && this.row().table();
        }
      };
      TableRow = class extends container_default {
        static blotName = "table-row";
        static tagName = "TR";
        checkMerge() {
          if (super.checkMerge() && this.next.children.head != null) {
            const thisHead = this.children.head.formats();
            const thisTail = this.children.tail.formats();
            const nextHead = this.next.children.head.formats();
            const nextTail = this.next.children.tail.formats();
            return thisHead.table === thisTail.table && thisHead.table === nextHead.table && thisHead.table === nextTail.table;
          }
          return false;
        }
        optimize(context) {
          super.optimize(context);
          this.children.forEach((child) => {
            if (child.next == null) return;
            const childFormats = child.formats();
            const nextFormats = child.next.formats();
            if (childFormats.table !== nextFormats.table) {
              const next = this.splitAfter(child);
              if (next) {
                next.optimize();
              }
              if (this.prev) {
                this.prev.optimize();
              }
            }
          });
        }
        rowOffset() {
          if (this.parent) {
            return this.parent.children.indexOf(this);
          }
          return -1;
        }
        table() {
          return this.parent && this.parent.parent;
        }
      };
      TableBody = class extends container_default {
        static blotName = "table-body";
        static tagName = "TBODY";
      };
      TableContainer = class extends container_default {
        static blotName = "table-container";
        static tagName = "TABLE";
        balanceCells() {
          const rows = this.descendants(TableRow);
          const maxColumns = rows.reduce((max, row) => {
            return Math.max(row.children.length, max);
          }, 0);
          rows.forEach((row) => {
            new Array(maxColumns - row.children.length).fill(0).forEach(() => {
              let value;
              if (row.children.head != null) {
                value = TableCell.formats(row.children.head.domNode);
              }
              const blot = this.scroll.create(TableCell.blotName, value);
              row.appendChild(blot);
              blot.optimize();
            });
          });
        }
        cells(column) {
          return this.rows().map((row) => row.children.at(column));
        }
        deleteColumn(index) {
          const [body] = this.descendant(TableBody);
          if (body == null || body.children.head == null) return;
          body.children.forEach((row) => {
            const cell = row.children.at(index);
            if (cell != null) {
              cell.remove();
            }
          });
        }
        insertColumn(index) {
          const [body] = this.descendant(TableBody);
          if (body == null || body.children.head == null) return;
          body.children.forEach((row) => {
            const ref = row.children.at(index);
            const value = TableCell.formats(row.children.head.domNode);
            const cell = this.scroll.create(TableCell.blotName, value);
            row.insertBefore(cell, ref);
          });
        }
        insertRow(index) {
          const [body] = this.descendant(TableBody);
          if (body == null || body.children.head == null) return;
          const id = tableId();
          const row = this.scroll.create(TableRow.blotName);
          body.children.head.children.forEach(() => {
            const cell = this.scroll.create(TableCell.blotName, id);
            row.appendChild(cell);
          });
          const ref = body.children.at(index);
          body.insertBefore(row, ref);
        }
        rows() {
          const body = this.children.head;
          if (body == null) return [];
          return body.children.map((row) => row);
        }
      };
      TableContainer.allowedChildren = [TableBody];
      TableBody.requiredContainer = TableContainer;
      TableBody.allowedChildren = [TableRow];
      TableRow.requiredContainer = TableBody;
      TableRow.allowedChildren = [TableCell];
      TableCell.requiredContainer = TableRow;
    }
  });

  // node_modules/quill/modules/table.js
  var import_quill_delta11, Table, table_default;
  var init_table2 = __esm({
    "node_modules/quill/modules/table.js"() {
      import_quill_delta11 = __toESM(require_Delta(), 1);
      init_quill();
      init_module();
      init_table();
      Table = class extends module_default2 {
        static register() {
          Quill.register(TableCell);
          Quill.register(TableRow);
          Quill.register(TableBody);
          Quill.register(TableContainer);
        }
        constructor() {
          super(...arguments);
          this.listenBalanceCells();
        }
        balanceTables() {
          this.quill.scroll.descendants(TableContainer).forEach((table) => {
            table.balanceCells();
          });
        }
        deleteColumn() {
          const [table, , cell] = this.getTable();
          if (cell == null) return;
          table.deleteColumn(cell.cellOffset());
          this.quill.update(Quill.sources.USER);
        }
        deleteRow() {
          const [, row] = this.getTable();
          if (row == null) return;
          row.remove();
          this.quill.update(Quill.sources.USER);
        }
        deleteTable() {
          const [table] = this.getTable();
          if (table == null) return;
          const offset = table.offset();
          table.remove();
          this.quill.update(Quill.sources.USER);
          this.quill.setSelection(offset, Quill.sources.SILENT);
        }
        getTable() {
          let range = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : this.quill.getSelection();
          if (range == null) return [null, null, null, -1];
          const [cell, offset] = this.quill.getLine(range.index);
          if (cell == null || cell.statics.blotName !== TableCell.blotName) {
            return [null, null, null, -1];
          }
          const row = cell.parent;
          const table = row.parent.parent;
          return [table, row, cell, offset];
        }
        insertColumn(offset) {
          const range = this.quill.getSelection();
          if (!range) return;
          const [table, row, cell] = this.getTable(range);
          if (cell == null) return;
          const column = cell.cellOffset();
          table.insertColumn(column + offset);
          this.quill.update(Quill.sources.USER);
          let shift = row.rowOffset();
          if (offset === 0) {
            shift += 1;
          }
          this.quill.setSelection(range.index + shift, range.length, Quill.sources.SILENT);
        }
        insertColumnLeft() {
          this.insertColumn(0);
        }
        insertColumnRight() {
          this.insertColumn(1);
        }
        insertRow(offset) {
          const range = this.quill.getSelection();
          if (!range) return;
          const [table, row, cell] = this.getTable(range);
          if (cell == null) return;
          const index = row.rowOffset();
          table.insertRow(index + offset);
          this.quill.update(Quill.sources.USER);
          if (offset > 0) {
            this.quill.setSelection(range, Quill.sources.SILENT);
          } else {
            this.quill.setSelection(range.index + row.children.length, range.length, Quill.sources.SILENT);
          }
        }
        insertRowAbove() {
          this.insertRow(0);
        }
        insertRowBelow() {
          this.insertRow(1);
        }
        insertTable(rows, columns) {
          const range = this.quill.getSelection();
          if (range == null) return;
          const delta = new Array(rows).fill(0).reduce((memo) => {
            const text = new Array(columns).fill("\n").join("");
            return memo.insert(text, {
              table: tableId()
            });
          }, new import_quill_delta11.default().retain(range.index));
          this.quill.updateContents(delta, Quill.sources.USER);
          this.quill.setSelection(range.index, Quill.sources.SILENT);
          this.balanceTables();
        }
        listenBalanceCells() {
          this.quill.on(Quill.events.SCROLL_OPTIMIZE, (mutations) => {
            mutations.some((mutation) => {
              if (["TD", "TR", "TBODY", "TABLE"].includes(mutation.target.tagName)) {
                this.quill.once(Quill.events.TEXT_CHANGE, (delta, old, source) => {
                  if (source !== Quill.sources.USER) return;
                  this.balanceTables();
                });
                return true;
              }
              return false;
            });
          });
        }
      };
      table_default = Table;
    }
  });

  // node_modules/quill/modules/toolbar.js
  function addButton(container, format, value) {
    const input = document.createElement("button");
    input.setAttribute("type", "button");
    input.classList.add(`ql-${format}`);
    input.setAttribute("aria-pressed", "false");
    if (value != null) {
      input.value = value;
      input.setAttribute("aria-label", `${format}: ${value}`);
    } else {
      input.setAttribute("aria-label", format);
    }
    container.appendChild(input);
  }
  function addControls(container, groups) {
    if (!Array.isArray(groups[0])) {
      groups = [groups];
    }
    groups.forEach((controls) => {
      const group = document.createElement("span");
      group.classList.add("ql-formats");
      controls.forEach((control) => {
        if (typeof control === "string") {
          addButton(group, control);
        } else {
          const format = Object.keys(control)[0];
          const value = control[format];
          if (Array.isArray(value)) {
            addSelect(group, format, value);
          } else {
            addButton(group, format, value);
          }
        }
      });
      container.appendChild(group);
    });
  }
  function addSelect(container, format, values) {
    const input = document.createElement("select");
    input.classList.add(`ql-${format}`);
    values.forEach((value) => {
      const option = document.createElement("option");
      if (value !== false) {
        option.setAttribute("value", String(value));
      } else {
        option.setAttribute("selected", "selected");
      }
      input.appendChild(option);
    });
    container.appendChild(input);
  }
  var import_quill_delta12, debug7, Toolbar;
  var init_toolbar = __esm({
    "node_modules/quill/modules/toolbar.js"() {
      import_quill_delta12 = __toESM(require_Delta(), 1);
      init_parchment();
      init_quill();
      init_logger();
      init_module();
      debug7 = logger_default("quill:toolbar");
      Toolbar = class extends module_default2 {
        constructor(quill, options) {
          super(quill, options);
          if (Array.isArray(this.options.container)) {
            const container = document.createElement("div");
            container.setAttribute("role", "toolbar");
            addControls(container, this.options.container);
            quill.container?.parentNode?.insertBefore(container, quill.container);
            this.container = container;
          } else if (typeof this.options.container === "string") {
            this.container = document.querySelector(this.options.container);
          } else {
            this.container = this.options.container;
          }
          if (!(this.container instanceof HTMLElement)) {
            debug7.error("Container required for toolbar", this.options);
            return;
          }
          this.container.classList.add("ql-toolbar");
          this.controls = [];
          this.handlers = {};
          if (this.options.handlers) {
            Object.keys(this.options.handlers).forEach((format) => {
              const handler4 = this.options.handlers?.[format];
              if (handler4) {
                this.addHandler(format, handler4);
              }
            });
          }
          Array.from(this.container.querySelectorAll("button, select")).forEach((input) => {
            this.attach(input);
          });
          this.quill.on(Quill.events.EDITOR_CHANGE, () => {
            const [range] = this.quill.selection.getRange();
            this.update(range);
          });
        }
        addHandler(format, handler4) {
          this.handlers[format] = handler4;
        }
        attach(input) {
          let format = Array.from(input.classList).find((className) => {
            return className.indexOf("ql-") === 0;
          });
          if (!format) return;
          format = format.slice("ql-".length);
          if (input.tagName === "BUTTON") {
            input.setAttribute("type", "button");
          }
          if (this.handlers[format] == null && this.quill.scroll.query(format) == null) {
            debug7.warn("ignoring attaching to nonexistent format", format, input);
            return;
          }
          const eventName = input.tagName === "SELECT" ? "change" : "click";
          input.addEventListener(eventName, (e) => {
            let value;
            if (input.tagName === "SELECT") {
              if (input.selectedIndex < 0) return;
              const selected = input.options[input.selectedIndex];
              if (selected.hasAttribute("selected")) {
                value = false;
              } else {
                value = selected.value || false;
              }
            } else {
              if (input.classList.contains("ql-active")) {
                value = false;
              } else {
                value = input.value || !input.hasAttribute("value");
              }
              e.preventDefault();
            }
            this.quill.focus();
            const [range] = this.quill.selection.getRange();
            if (this.handlers[format] != null) {
              this.handlers[format].call(this, value);
            } else if (
              // @ts-expect-error
              this.quill.scroll.query(format).prototype instanceof EmbedBlot$1
            ) {
              value = prompt(`Enter ${format}`);
              if (!value) return;
              this.quill.updateContents(new import_quill_delta12.default().retain(range.index).delete(range.length).insert({
                [format]: value
              }), Quill.sources.USER);
            } else {
              this.quill.format(format, value, Quill.sources.USER);
            }
            this.update(range);
          });
          this.controls.push([format, input]);
        }
        update(range) {
          const formats = range == null ? {} : this.quill.getFormat(range);
          this.controls.forEach((pair) => {
            const [format, input] = pair;
            if (input.tagName === "SELECT") {
              let option = null;
              if (range == null) {
                option = null;
              } else if (formats[format] == null) {
                option = input.querySelector("option[selected]");
              } else if (!Array.isArray(formats[format])) {
                let value = formats[format];
                if (typeof value === "string") {
                  value = value.replace(/"/g, '\\"');
                }
                option = input.querySelector(`option[value="${value}"]`);
              }
              if (option == null) {
                input.value = "";
                input.selectedIndex = -1;
              } else {
                option.selected = true;
              }
            } else if (range == null) {
              input.classList.remove("ql-active");
              input.setAttribute("aria-pressed", "false");
            } else if (input.hasAttribute("value")) {
              const value = formats[format];
              const isActive = value === input.getAttribute("value") || value != null && value.toString() === input.getAttribute("value") || value == null && !input.getAttribute("value");
              input.classList.toggle("ql-active", isActive);
              input.setAttribute("aria-pressed", isActive.toString());
            } else {
              const isActive = formats[format] != null;
              input.classList.toggle("ql-active", isActive);
              input.setAttribute("aria-pressed", isActive.toString());
            }
          });
        }
      };
      Toolbar.DEFAULTS = {};
      Toolbar.DEFAULTS = {
        container: null,
        handlers: {
          clean() {
            const range = this.quill.getSelection();
            if (range == null) return;
            if (range.length === 0) {
              const formats = this.quill.getFormat();
              Object.keys(formats).forEach((name) => {
                if (this.quill.scroll.query(name, Scope.INLINE) != null) {
                  this.quill.format(name, false, Quill.sources.USER);
                }
              });
            } else {
              this.quill.removeFormat(range.index, range.length, Quill.sources.USER);
            }
          },
          direction(value) {
            const {
              align
            } = this.quill.getFormat();
            if (value === "rtl" && align == null) {
              this.quill.format("align", "right", Quill.sources.USER);
            } else if (!value && align === "right") {
              this.quill.format("align", false, Quill.sources.USER);
            }
            this.quill.format("direction", value, Quill.sources.USER);
          },
          indent(value) {
            const range = this.quill.getSelection();
            const formats = this.quill.getFormat(range);
            const indent = parseInt(formats.indent || 0, 10);
            if (value === "+1" || value === "-1") {
              let modifier = value === "+1" ? 1 : -1;
              if (formats.direction === "rtl") modifier *= -1;
              this.quill.format("indent", indent + modifier, Quill.sources.USER);
            }
          },
          link(value) {
            if (value === true) {
              value = prompt("Enter link URL:");
            }
            this.quill.format("link", value, Quill.sources.USER);
          },
          list(value) {
            const range = this.quill.getSelection();
            const formats = this.quill.getFormat(range);
            if (value === "check") {
              if (formats.list === "checked" || formats.list === "unchecked") {
                this.quill.format("list", false, Quill.sources.USER);
              } else {
                this.quill.format("list", "unchecked", Quill.sources.USER);
              }
            } else {
              this.quill.format("list", value, Quill.sources.USER);
            }
          }
        }
      };
    }
  });

  // node_modules/quill/ui/icons.js
  var alignLeftIcon, alignCenterIcon, alignRightIcon, alignJustifyIcon, backgroundIcon, blockquoteIcon, boldIcon, cleanIcon, codeIcon, colorIcon, directionLeftToRightIcon, directionRightToLeftIcon, formulaIcon, headerIcon, header2Icon, header3Icon, header4Icon, header5Icon, header6Icon, italicIcon, imageIcon, indentIcon, outdentIcon, linkIcon, listBulletIcon, listCheckIcon, listOrderedIcon, subscriptIcon, superscriptIcon, strikeIcon, tableIcon, underlineIcon, videoIcon, icons_default;
  var init_icons = __esm({
    "node_modules/quill/ui/icons.js"() {
      alignLeftIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="3" x2="15" y1="9" y2="9"/><line class="ql-stroke" x1="3" x2="13" y1="14" y2="14"/><line class="ql-stroke" x1="3" x2="9" y1="4" y2="4"/></svg>';
      alignCenterIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="15" x2="3" y1="9" y2="9"/><line class="ql-stroke" x1="14" x2="4" y1="14" y2="14"/><line class="ql-stroke" x1="12" x2="6" y1="4" y2="4"/></svg>';
      alignRightIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="15" x2="3" y1="9" y2="9"/><line class="ql-stroke" x1="15" x2="5" y1="14" y2="14"/><line class="ql-stroke" x1="15" x2="9" y1="4" y2="4"/></svg>';
      alignJustifyIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="15" x2="3" y1="9" y2="9"/><line class="ql-stroke" x1="15" x2="3" y1="14" y2="14"/><line class="ql-stroke" x1="15" x2="3" y1="4" y2="4"/></svg>';
      backgroundIcon = '<svg viewbox="0 0 18 18"><g class="ql-fill ql-color-label"><polygon points="6 6.868 6 6 5 6 5 7 5.942 7 6 6.868"/><rect height="1" width="1" x="4" y="4"/><polygon points="6.817 5 6 5 6 6 6.38 6 6.817 5"/><rect height="1" width="1" x="2" y="6"/><rect height="1" width="1" x="3" y="5"/><rect height="1" width="1" x="4" y="7"/><polygon points="4 11.439 4 11 3 11 3 12 3.755 12 4 11.439"/><rect height="1" width="1" x="2" y="12"/><rect height="1" width="1" x="2" y="9"/><rect height="1" width="1" x="2" y="15"/><polygon points="4.63 10 4 10 4 11 4.192 11 4.63 10"/><rect height="1" width="1" x="3" y="8"/><path d="M10.832,4.2L11,4.582V4H10.708A1.948,1.948,0,0,1,10.832,4.2Z"/><path d="M7,4.582L7.168,4.2A1.929,1.929,0,0,1,7.292,4H7V4.582Z"/><path d="M8,13H7.683l-0.351.8a1.933,1.933,0,0,1-.124.2H8V13Z"/><rect height="1" width="1" x="12" y="2"/><rect height="1" width="1" x="11" y="3"/><path d="M9,3H8V3.282A1.985,1.985,0,0,1,9,3Z"/><rect height="1" width="1" x="2" y="3"/><rect height="1" width="1" x="6" y="2"/><rect height="1" width="1" x="3" y="2"/><rect height="1" width="1" x="5" y="3"/><rect height="1" width="1" x="9" y="2"/><rect height="1" width="1" x="15" y="14"/><polygon points="13.447 10.174 13.469 10.225 13.472 10.232 13.808 11 14 11 14 10 13.37 10 13.447 10.174"/><rect height="1" width="1" x="13" y="7"/><rect height="1" width="1" x="15" y="5"/><rect height="1" width="1" x="14" y="6"/><rect height="1" width="1" x="15" y="8"/><rect height="1" width="1" x="14" y="9"/><path d="M3.775,14H3v1H4V14.314A1.97,1.97,0,0,1,3.775,14Z"/><rect height="1" width="1" x="14" y="3"/><polygon points="12 6.868 12 6 11.62 6 12 6.868"/><rect height="1" width="1" x="15" y="2"/><rect height="1" width="1" x="12" y="5"/><rect height="1" width="1" x="13" y="4"/><polygon points="12.933 9 13 9 13 8 12.495 8 12.933 9"/><rect height="1" width="1" x="9" y="14"/><rect height="1" width="1" x="8" y="15"/><path d="M6,14.926V15H7V14.316A1.993,1.993,0,0,1,6,14.926Z"/><rect height="1" width="1" x="5" y="15"/><path d="M10.668,13.8L10.317,13H10v1h0.792A1.947,1.947,0,0,1,10.668,13.8Z"/><rect height="1" width="1" x="11" y="15"/><path d="M14.332,12.2a1.99,1.99,0,0,1,.166.8H15V12H14.245Z"/><rect height="1" width="1" x="14" y="15"/><rect height="1" width="1" x="15" y="11"/></g><polyline class="ql-stroke" points="5.5 13 9 5 12.5 13"/><line class="ql-stroke" x1="11.63" x2="6.38" y1="11" y2="11"/></svg>';
      blockquoteIcon = '<svg viewbox="0 0 18 18"><rect class="ql-fill ql-stroke" height="3" width="3" x="4" y="5"/><rect class="ql-fill ql-stroke" height="3" width="3" x="11" y="5"/><path class="ql-even ql-fill ql-stroke" d="M7,8c0,4.031-3,5-3,5"/><path class="ql-even ql-fill ql-stroke" d="M14,8c0,4.031-3,5-3,5"/></svg>';
      boldIcon = '<svg viewbox="0 0 18 18"><path class="ql-stroke" d="M5,4H9.5A2.5,2.5,0,0,1,12,6.5v0A2.5,2.5,0,0,1,9.5,9H5A0,0,0,0,1,5,9V4A0,0,0,0,1,5,4Z"/><path class="ql-stroke" d="M5,9h5.5A2.5,2.5,0,0,1,13,11.5v0A2.5,2.5,0,0,1,10.5,14H5a0,0,0,0,1,0,0V9A0,0,0,0,1,5,9Z"/></svg>';
      cleanIcon = '<svg class="" viewbox="0 0 18 18"><line class="ql-stroke" x1="5" x2="13" y1="3" y2="3"/><line class="ql-stroke" x1="6" x2="9.35" y1="12" y2="3"/><line class="ql-stroke" x1="11" x2="15" y1="11" y2="15"/><line class="ql-stroke" x1="15" x2="11" y1="11" y2="15"/><rect class="ql-fill" height="1" rx="0.5" ry="0.5" width="7" x="2" y="14"/></svg>';
      codeIcon = '<svg viewbox="0 0 18 18"><polyline class="ql-even ql-stroke" points="5 7 3 9 5 11"/><polyline class="ql-even ql-stroke" points="13 7 15 9 13 11"/><line class="ql-stroke" x1="10" x2="8" y1="5" y2="13"/></svg>';
      colorIcon = '<svg viewbox="0 0 18 18"><line class="ql-color-label ql-stroke ql-transparent" x1="3" x2="15" y1="15" y2="15"/><polyline class="ql-stroke" points="5.5 11 9 3 12.5 11"/><line class="ql-stroke" x1="11.63" x2="6.38" y1="9" y2="9"/></svg>';
      directionLeftToRightIcon = '<svg viewbox="0 0 18 18"><polygon class="ql-stroke ql-fill" points="3 11 5 9 3 7 3 11"/><line class="ql-stroke ql-fill" x1="15" x2="11" y1="4" y2="4"/><path class="ql-fill" d="M11,3a3,3,0,0,0,0,6h1V3H11Z"/><rect class="ql-fill" height="11" width="1" x="11" y="4"/><rect class="ql-fill" height="11" width="1" x="13" y="4"/></svg>';
      directionRightToLeftIcon = '<svg viewbox="0 0 18 18"><polygon class="ql-stroke ql-fill" points="15 12 13 10 15 8 15 12"/><line class="ql-stroke ql-fill" x1="9" x2="5" y1="4" y2="4"/><path class="ql-fill" d="M5,3A3,3,0,0,0,5,9H6V3H5Z"/><rect class="ql-fill" height="11" width="1" x="5" y="4"/><rect class="ql-fill" height="11" width="1" x="7" y="4"/></svg>';
      formulaIcon = '<svg viewbox="0 0 18 18"><path class="ql-fill" d="M11.759,2.482a2.561,2.561,0,0,0-3.53.607A7.656,7.656,0,0,0,6.8,6.2C6.109,9.188,5.275,14.677,4.15,14.927a1.545,1.545,0,0,0-1.3-.933A0.922,0.922,0,0,0,2,15.036S1.954,16,4.119,16s3.091-2.691,3.7-5.553c0.177-.826.36-1.726,0.554-2.6L8.775,6.2c0.381-1.421.807-2.521,1.306-2.676a1.014,1.014,0,0,0,1.02.56A0.966,0.966,0,0,0,11.759,2.482Z"/><rect class="ql-fill" height="1.6" rx="0.8" ry="0.8" width="5" x="5.15" y="6.2"/><path class="ql-fill" d="M13.663,12.027a1.662,1.662,0,0,1,.266-0.276q0.193,0.069.456,0.138a2.1,2.1,0,0,0,.535.069,1.075,1.075,0,0,0,.767-0.3,1.044,1.044,0,0,0,.314-0.8,0.84,0.84,0,0,0-.238-0.619,0.8,0.8,0,0,0-.594-0.239,1.154,1.154,0,0,0-.781.3,4.607,4.607,0,0,0-.781,1q-0.091.15-.218,0.346l-0.246.38c-0.068-.288-0.137-0.582-0.212-0.885-0.459-1.847-2.494-.984-2.941-0.8-0.482.2-.353,0.647-0.094,0.529a0.869,0.869,0,0,1,1.281.585c0.217,0.751.377,1.436,0.527,2.038a5.688,5.688,0,0,1-.362.467,2.69,2.69,0,0,1-.264.271q-0.221-.08-0.471-0.147a2.029,2.029,0,0,0-.522-0.066,1.079,1.079,0,0,0-.768.3A1.058,1.058,0,0,0,9,15.131a0.82,0.82,0,0,0,.832.852,1.134,1.134,0,0,0,.787-0.3,5.11,5.11,0,0,0,.776-0.993q0.141-.219.215-0.34c0.046-.076.122-0.194,0.223-0.346a2.786,2.786,0,0,0,.918,1.726,2.582,2.582,0,0,0,2.376-.185c0.317-.181.212-0.565,0-0.494A0.807,0.807,0,0,1,14.176,15a5.159,5.159,0,0,1-.913-2.446l0,0Q13.487,12.24,13.663,12.027Z"/></svg>';
      headerIcon = '<svg viewBox="0 0 18 18"><path class="ql-fill" d="M10,4V14a1,1,0,0,1-2,0V10H3v4a1,1,0,0,1-2,0V4A1,1,0,0,1,3,4V8H8V4a1,1,0,0,1,2,0Zm6.06787,9.209H14.98975V7.59863a.54085.54085,0,0,0-.605-.60547h-.62744a1.01119,1.01119,0,0,0-.748.29688L11.645,8.56641a.5435.5435,0,0,0-.022.8584l.28613.30762a.53861.53861,0,0,0,.84717.0332l.09912-.08789a1.2137,1.2137,0,0,0,.2417-.35254h.02246s-.01123.30859-.01123.60547V13.209H12.041a.54085.54085,0,0,0-.605.60547v.43945a.54085.54085,0,0,0,.605.60547h4.02686a.54085.54085,0,0,0,.605-.60547v-.43945A.54085.54085,0,0,0,16.06787,13.209Z"/></svg>';
      header2Icon = '<svg viewBox="0 0 18 18"><path class="ql-fill" d="M16.73975,13.81445v.43945a.54085.54085,0,0,1-.605.60547H11.855a.58392.58392,0,0,1-.64893-.60547V14.0127c0-2.90527,3.39941-3.42187,3.39941-4.55469a.77675.77675,0,0,0-.84717-.78125,1.17684,1.17684,0,0,0-.83594.38477c-.2749.26367-.561.374-.85791.13184l-.4292-.34082c-.30811-.24219-.38525-.51758-.1543-.81445a2.97155,2.97155,0,0,1,2.45361-1.17676,2.45393,2.45393,0,0,1,2.68408,2.40918c0,2.45312-3.1792,2.92676-3.27832,3.93848h2.79443A.54085.54085,0,0,1,16.73975,13.81445ZM9,3A.99974.99974,0,0,0,8,4V8H3V4A1,1,0,0,0,1,4V14a1,1,0,0,0,2,0V10H8v4a1,1,0,0,0,2,0V4A.99974.99974,0,0,0,9,3Z"/></svg>';
      header3Icon = '<svg viewBox="0 0 18 18"><path class="ql-fill" d="M16.65186,12.30664a2.6742,2.6742,0,0,1-2.915,2.68457,3.96592,3.96592,0,0,1-2.25537-.6709.56007.56007,0,0,1-.13232-.83594L11.64648,13c.209-.34082.48389-.36328.82471-.1543a2.32654,2.32654,0,0,0,1.12256.33008c.71484,0,1.12207-.35156,1.12207-.78125,0-.61523-.61621-.86816-1.46338-.86816H13.2085a.65159.65159,0,0,1-.68213-.41895l-.05518-.10937a.67114.67114,0,0,1,.14307-.78125l.71533-.86914a8.55289,8.55289,0,0,1,.68213-.7373V8.58887a3.93913,3.93913,0,0,1-.748.05469H11.9873a.54085.54085,0,0,1-.605-.60547V7.59863a.54085.54085,0,0,1,.605-.60547h3.75146a.53773.53773,0,0,1,.60547.59375v.17676a1.03723,1.03723,0,0,1-.27539.748L14.74854,10.0293A2.31132,2.31132,0,0,1,16.65186,12.30664ZM9,3A.99974.99974,0,0,0,8,4V8H3V4A1,1,0,0,0,1,4V14a1,1,0,0,0,2,0V10H8v4a1,1,0,0,0,2,0V4A.99974.99974,0,0,0,9,3Z"/></svg>';
      header4Icon = '<svg viewBox="0 0 18 18"><path class="ql-fill" d="M10,4V14a1,1,0,0,1-2,0V10H3v4a1,1,0,0,1-2,0V4A1,1,0,0,1,3,4V8H8V4a1,1,0,0,1,2,0Zm7.05371,7.96582v.38477c0,.39648-.165.60547-.46191.60547h-.47314v1.29785a.54085.54085,0,0,1-.605.60547h-.69336a.54085.54085,0,0,1-.605-.60547V12.95605H11.333a.5412.5412,0,0,1-.60547-.60547v-.15332a1.199,1.199,0,0,1,.22021-.748l2.56348-4.05957a.7819.7819,0,0,1,.72607-.39648h1.27637a.54085.54085,0,0,1,.605.60547v3.7627h.33008A.54055.54055,0,0,1,17.05371,11.96582ZM14.28125,8.7207h-.022a4.18969,4.18969,0,0,1-.38525.81348l-1.188,1.80469v.02246h1.5293V9.60059A7.04058,7.04058,0,0,1,14.28125,8.7207Z"/></svg>';
      header5Icon = '<svg viewBox="0 0 18 18"><path class="ql-fill" d="M16.74023,12.18555a2.75131,2.75131,0,0,1-2.91553,2.80566,3.908,3.908,0,0,1-2.25537-.68164.54809.54809,0,0,1-.13184-.8252L11.73438,13c.209-.34082.48389-.36328.8252-.1543a2.23757,2.23757,0,0,0,1.1001.33008,1.01827,1.01827,0,0,0,1.1001-.96777c0-.61621-.53906-.97949-1.25439-.97949a2.15554,2.15554,0,0,0-.64893.09961,1.15209,1.15209,0,0,1-.814.01074l-.12109-.04395a.64116.64116,0,0,1-.45117-.71484l.231-3.00391a.56666.56666,0,0,1,.62744-.583H15.541a.54085.54085,0,0,1,.605.60547v.43945a.54085.54085,0,0,1-.605.60547H13.41748l-.04395.72559a1.29306,1.29306,0,0,1-.04395.30859h.022a2.39776,2.39776,0,0,1,.57227-.07715A2.53266,2.53266,0,0,1,16.74023,12.18555ZM9,3A.99974.99974,0,0,0,8,4V8H3V4A1,1,0,0,0,1,4V14a1,1,0,0,0,2,0V10H8v4a1,1,0,0,0,2,0V4A.99974.99974,0,0,0,9,3Z"/></svg>';
      header6Icon = '<svg viewBox="0 0 18 18"><path class="ql-fill" d="M14.51758,9.64453a1.85627,1.85627,0,0,0-1.24316.38477H13.252a1.73532,1.73532,0,0,1,1.72754-1.4082,2.66491,2.66491,0,0,1,.5498.06641c.35254.05469.57227.01074.70508-.40723l.16406-.5166a.53393.53393,0,0,0-.373-.75977,4.83723,4.83723,0,0,0-1.17773-.14258c-2.43164,0-3.7627,2.17773-3.7627,4.43359,0,2.47559,1.60645,3.69629,3.19043,3.69629A2.70585,2.70585,0,0,0,16.96,12.19727,2.43861,2.43861,0,0,0,14.51758,9.64453Zm-.23047,3.58691c-.67187,0-1.22168-.81445-1.22168-1.45215,0-.47363.30762-.583.72559-.583.96875,0,1.27734.59375,1.27734,1.12207A.82182.82182,0,0,1,14.28711,13.23145ZM10,4V14a1,1,0,0,1-2,0V10H3v4a1,1,0,0,1-2,0V4A1,1,0,0,1,3,4V8H8V4a1,1,0,0,1,2,0Z"/></svg>';
      italicIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="7" x2="13" y1="4" y2="4"/><line class="ql-stroke" x1="5" x2="11" y1="14" y2="14"/><line class="ql-stroke" x1="8" x2="10" y1="14" y2="4"/></svg>';
      imageIcon = '<svg viewbox="0 0 18 18"><rect class="ql-stroke" height="10" width="12" x="3" y="4"/><circle class="ql-fill" cx="6" cy="7" r="1"/><polyline class="ql-even ql-fill" points="5 12 5 11 7 9 8 10 11 7 13 9 13 12 5 12"/></svg>';
      indentIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="3" x2="15" y1="14" y2="14"/><line class="ql-stroke" x1="3" x2="15" y1="4" y2="4"/><line class="ql-stroke" x1="9" x2="15" y1="9" y2="9"/><polyline class="ql-fill ql-stroke" points="3 7 3 11 5 9 3 7"/></svg>';
      outdentIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="3" x2="15" y1="14" y2="14"/><line class="ql-stroke" x1="3" x2="15" y1="4" y2="4"/><line class="ql-stroke" x1="9" x2="15" y1="9" y2="9"/><polyline class="ql-stroke" points="5 7 5 11 3 9 5 7"/></svg>';
      linkIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="7" x2="11" y1="7" y2="11"/><path class="ql-even ql-stroke" d="M8.9,4.577a3.476,3.476,0,0,1,.36,4.679A3.476,3.476,0,0,1,4.577,8.9C3.185,7.5,2.035,6.4,4.217,4.217S7.5,3.185,8.9,4.577Z"/><path class="ql-even ql-stroke" d="M13.423,9.1a3.476,3.476,0,0,0-4.679-.36,3.476,3.476,0,0,0,.36,4.679c1.392,1.392,2.5,2.542,4.679.36S14.815,10.5,13.423,9.1Z"/></svg>';
      listBulletIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="6" x2="15" y1="4" y2="4"/><line class="ql-stroke" x1="6" x2="15" y1="9" y2="9"/><line class="ql-stroke" x1="6" x2="15" y1="14" y2="14"/><line class="ql-stroke" x1="3" x2="3" y1="4" y2="4"/><line class="ql-stroke" x1="3" x2="3" y1="9" y2="9"/><line class="ql-stroke" x1="3" x2="3" y1="14" y2="14"/></svg>';
      listCheckIcon = '<svg class="" viewbox="0 0 18 18"><line class="ql-stroke" x1="9" x2="15" y1="4" y2="4"/><polyline class="ql-stroke" points="3 4 4 5 6 3"/><line class="ql-stroke" x1="9" x2="15" y1="14" y2="14"/><polyline class="ql-stroke" points="3 14 4 15 6 13"/><line class="ql-stroke" x1="9" x2="15" y1="9" y2="9"/><polyline class="ql-stroke" points="3 9 4 10 6 8"/></svg>';
      listOrderedIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke" x1="7" x2="15" y1="4" y2="4"/><line class="ql-stroke" x1="7" x2="15" y1="9" y2="9"/><line class="ql-stroke" x1="7" x2="15" y1="14" y2="14"/><line class="ql-stroke ql-thin" x1="2.5" x2="4.5" y1="5.5" y2="5.5"/><path class="ql-fill" d="M3.5,6A0.5,0.5,0,0,1,3,5.5V3.085l-0.276.138A0.5,0.5,0,0,1,2.053,3c-0.124-.247-0.023-0.324.224-0.447l1-.5A0.5,0.5,0,0,1,4,2.5v3A0.5,0.5,0,0,1,3.5,6Z"/><path class="ql-stroke ql-thin" d="M4.5,10.5h-2c0-.234,1.85-1.076,1.85-2.234A0.959,0.959,0,0,0,2.5,8.156"/><path class="ql-stroke ql-thin" d="M2.5,14.846a0.959,0.959,0,0,0,1.85-.109A0.7,0.7,0,0,0,3.75,14a0.688,0.688,0,0,0,.6-0.736,0.959,0.959,0,0,0-1.85-.109"/></svg>';
      subscriptIcon = '<svg viewbox="0 0 18 18"><path class="ql-fill" d="M15.5,15H13.861a3.858,3.858,0,0,0,1.914-2.975,1.8,1.8,0,0,0-1.6-1.751A1.921,1.921,0,0,0,12.021,11.7a0.50013,0.50013,0,1,0,.957.291h0a0.914,0.914,0,0,1,1.053-.725,0.81,0.81,0,0,1,.744.762c0,1.076-1.16971,1.86982-1.93971,2.43082A1.45639,1.45639,0,0,0,12,15.5a0.5,0.5,0,0,0,.5.5h3A0.5,0.5,0,0,0,15.5,15Z"/><path class="ql-fill" d="M9.65,5.241a1,1,0,0,0-1.409.108L6,7.964,3.759,5.349A1,1,0,0,0,2.192,6.59178Q2.21541,6.6213,2.241,6.649L4.684,9.5,2.241,12.35A1,1,0,0,0,3.71,13.70722q0.02557-.02768.049-0.05722L6,11.036,8.241,13.65a1,1,0,1,0,1.567-1.24277Q9.78459,12.3777,9.759,12.35L7.316,9.5,9.759,6.651A1,1,0,0,0,9.65,5.241Z"/></svg>';
      superscriptIcon = '<svg viewbox="0 0 18 18"><path class="ql-fill" d="M15.5,7H13.861a4.015,4.015,0,0,0,1.914-2.975,1.8,1.8,0,0,0-1.6-1.751A1.922,1.922,0,0,0,12.021,3.7a0.5,0.5,0,1,0,.957.291,0.917,0.917,0,0,1,1.053-.725,0.81,0.81,0,0,1,.744.762c0,1.077-1.164,1.925-1.934,2.486A1.423,1.423,0,0,0,12,7.5a0.5,0.5,0,0,0,.5.5h3A0.5,0.5,0,0,0,15.5,7Z"/><path class="ql-fill" d="M9.651,5.241a1,1,0,0,0-1.41.108L6,7.964,3.759,5.349a1,1,0,1,0-1.519,1.3L4.683,9.5,2.241,12.35a1,1,0,1,0,1.519,1.3L6,11.036,8.241,13.65a1,1,0,0,0,1.519-1.3L7.317,9.5,9.759,6.651A1,1,0,0,0,9.651,5.241Z"/></svg>';
      strikeIcon = '<svg viewbox="0 0 18 18"><line class="ql-stroke ql-thin" x1="15.5" x2="2.5" y1="8.5" y2="9.5"/><path class="ql-fill" d="M9.007,8C6.542,7.791,6,7.519,6,6.5,6,5.792,7.283,5,9,5c1.571,0,2.765.679,2.969,1.309a1,1,0,0,0,1.9-.617C13.356,4.106,11.354,3,9,3,6.2,3,4,4.538,4,6.5a3.2,3.2,0,0,0,.5,1.843Z"/><path class="ql-fill" d="M8.984,10C11.457,10.208,12,10.479,12,11.5c0,0.708-1.283,1.5-3,1.5-1.571,0-2.765-.679-2.969-1.309a1,1,0,1,0-1.9.617C4.644,13.894,6.646,15,9,15c2.8,0,5-1.538,5-3.5a3.2,3.2,0,0,0-.5-1.843Z"/></svg>';
      tableIcon = '<svg viewbox="0 0 18 18"><rect class="ql-stroke" height="12" width="12" x="3" y="3"/><rect class="ql-fill" height="2" width="3" x="5" y="5"/><rect class="ql-fill" height="2" width="4" x="9" y="5"/><g class="ql-fill ql-transparent"><rect height="2" width="3" x="5" y="8"/><rect height="2" width="4" x="9" y="8"/><rect height="2" width="3" x="5" y="11"/><rect height="2" width="4" x="9" y="11"/></g></svg>';
      underlineIcon = '<svg viewbox="0 0 18 18"><path class="ql-stroke" d="M5,3V9a4.012,4.012,0,0,0,4,4H9a4.012,4.012,0,0,0,4-4V3"/><rect class="ql-fill" height="1" rx="0.5" ry="0.5" width="12" x="3" y="15"/></svg>';
      videoIcon = '<svg viewbox="0 0 18 18"><rect class="ql-stroke" height="12" width="12" x="3" y="3"/><rect class="ql-fill" height="12" width="1" x="5" y="3"/><rect class="ql-fill" height="12" width="1" x="12" y="3"/><rect class="ql-fill" height="2" width="8" x="5" y="8"/><rect class="ql-fill" height="1" width="3" x="3" y="5"/><rect class="ql-fill" height="1" width="3" x="3" y="7"/><rect class="ql-fill" height="1" width="3" x="3" y="10"/><rect class="ql-fill" height="1" width="3" x="3" y="12"/><rect class="ql-fill" height="1" width="3" x="12" y="5"/><rect class="ql-fill" height="1" width="3" x="12" y="7"/><rect class="ql-fill" height="1" width="3" x="12" y="10"/><rect class="ql-fill" height="1" width="3" x="12" y="12"/></svg>';
      icons_default = {
        align: {
          "": alignLeftIcon,
          center: alignCenterIcon,
          right: alignRightIcon,
          justify: alignJustifyIcon
        },
        background: backgroundIcon,
        blockquote: blockquoteIcon,
        bold: boldIcon,
        clean: cleanIcon,
        code: codeIcon,
        "code-block": codeIcon,
        color: colorIcon,
        direction: {
          "": directionLeftToRightIcon,
          rtl: directionRightToLeftIcon
        },
        formula: formulaIcon,
        header: {
          "1": headerIcon,
          "2": header2Icon,
          "3": header3Icon,
          "4": header4Icon,
          "5": header5Icon,
          "6": header6Icon
        },
        italic: italicIcon,
        image: imageIcon,
        indent: {
          "+1": indentIcon,
          "-1": outdentIcon
        },
        link: linkIcon,
        list: {
          bullet: listBulletIcon,
          check: listCheckIcon,
          ordered: listOrderedIcon
        },
        script: {
          sub: subscriptIcon,
          super: superscriptIcon
        },
        strike: strikeIcon,
        table: tableIcon,
        underline: underlineIcon,
        video: videoIcon
      };
    }
  });

  // node_modules/quill/ui/picker.js
  function toggleAriaAttribute(element, attribute) {
    element.setAttribute(attribute, `${!(element.getAttribute(attribute) === "true")}`);
  }
  var DropdownIcon, optionsCounter, Picker, picker_default;
  var init_picker = __esm({
    "node_modules/quill/ui/picker.js"() {
      DropdownIcon = '<svg viewbox="0 0 18 18"><polygon class="ql-stroke" points="7 11 9 13 11 11 7 11"/><polygon class="ql-stroke" points="7 7 9 5 11 7 7 7"/></svg>';
      optionsCounter = 0;
      Picker = class {
        constructor(select) {
          this.select = select;
          this.container = document.createElement("span");
          this.buildPicker();
          this.select.style.display = "none";
          this.select.parentNode.insertBefore(this.container, this.select);
          this.label.addEventListener("mousedown", () => {
            this.togglePicker();
          });
          this.label.addEventListener("keydown", (event) => {
            switch (event.key) {
              case "Enter":
                this.togglePicker();
                break;
              case "Escape":
                this.escape();
                event.preventDefault();
                break;
              default:
            }
          });
          this.select.addEventListener("change", this.update.bind(this));
        }
        togglePicker() {
          this.container.classList.toggle("ql-expanded");
          toggleAriaAttribute(this.label, "aria-expanded");
          toggleAriaAttribute(this.options, "aria-hidden");
        }
        buildItem(option) {
          const item = document.createElement("span");
          item.tabIndex = "0";
          item.setAttribute("role", "button");
          item.classList.add("ql-picker-item");
          const value = option.getAttribute("value");
          if (value) {
            item.setAttribute("data-value", value);
          }
          if (option.textContent) {
            item.setAttribute("data-label", option.textContent);
          }
          item.addEventListener("click", () => {
            this.selectItem(item, true);
          });
          item.addEventListener("keydown", (event) => {
            switch (event.key) {
              case "Enter":
                this.selectItem(item, true);
                event.preventDefault();
                break;
              case "Escape":
                this.escape();
                event.preventDefault();
                break;
              default:
            }
          });
          return item;
        }
        buildLabel() {
          const label = document.createElement("span");
          label.classList.add("ql-picker-label");
          label.innerHTML = DropdownIcon;
          label.tabIndex = "0";
          label.setAttribute("role", "button");
          label.setAttribute("aria-expanded", "false");
          this.container.appendChild(label);
          return label;
        }
        buildOptions() {
          const options = document.createElement("span");
          options.classList.add("ql-picker-options");
          options.setAttribute("aria-hidden", "true");
          options.tabIndex = "-1";
          options.id = `ql-picker-options-${optionsCounter}`;
          optionsCounter += 1;
          this.label.setAttribute("aria-controls", options.id);
          this.options = options;
          Array.from(this.select.options).forEach((option) => {
            const item = this.buildItem(option);
            options.appendChild(item);
            if (option.selected === true) {
              this.selectItem(item);
            }
          });
          this.container.appendChild(options);
        }
        buildPicker() {
          Array.from(this.select.attributes).forEach((item) => {
            this.container.setAttribute(item.name, item.value);
          });
          this.container.classList.add("ql-picker");
          this.label = this.buildLabel();
          this.buildOptions();
        }
        escape() {
          this.close();
          setTimeout(() => this.label.focus(), 1);
        }
        close() {
          this.container.classList.remove("ql-expanded");
          this.label.setAttribute("aria-expanded", "false");
          this.options.setAttribute("aria-hidden", "true");
        }
        selectItem(item) {
          let trigger2 = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : false;
          const selected = this.container.querySelector(".ql-selected");
          if (item === selected) return;
          if (selected != null) {
            selected.classList.remove("ql-selected");
          }
          if (item == null) return;
          item.classList.add("ql-selected");
          this.select.selectedIndex = Array.from(item.parentNode.children).indexOf(item);
          if (item.hasAttribute("data-value")) {
            this.label.setAttribute("data-value", item.getAttribute("data-value"));
          } else {
            this.label.removeAttribute("data-value");
          }
          if (item.hasAttribute("data-label")) {
            this.label.setAttribute("data-label", item.getAttribute("data-label"));
          } else {
            this.label.removeAttribute("data-label");
          }
          if (trigger2) {
            this.select.dispatchEvent(new Event("change"));
            this.close();
          }
        }
        update() {
          let option;
          if (this.select.selectedIndex > -1) {
            const item = (
              // @ts-expect-error Fix me later
              this.container.querySelector(".ql-picker-options").children[this.select.selectedIndex]
            );
            option = this.select.options[this.select.selectedIndex];
            this.selectItem(item);
          } else {
            this.selectItem(null);
          }
          const isActive = option != null && option !== this.select.querySelector("option[selected]");
          this.label.classList.toggle("ql-active", isActive);
        }
      };
      picker_default = Picker;
    }
  });

  // node_modules/quill/ui/color-picker.js
  var ColorPicker, color_picker_default;
  var init_color_picker = __esm({
    "node_modules/quill/ui/color-picker.js"() {
      init_picker();
      ColorPicker = class extends picker_default {
        constructor(select, label) {
          super(select);
          this.label.innerHTML = label;
          this.container.classList.add("ql-color-picker");
          Array.from(this.container.querySelectorAll(".ql-picker-item")).slice(0, 7).forEach((item) => {
            item.classList.add("ql-primary");
          });
        }
        buildItem(option) {
          const item = super.buildItem(option);
          item.style.backgroundColor = option.getAttribute("value") || "";
          return item;
        }
        selectItem(item, trigger2) {
          super.selectItem(item, trigger2);
          const colorLabel = this.label.querySelector(".ql-color-label");
          const value = item ? item.getAttribute("data-value") || "" : "";
          if (colorLabel) {
            if (colorLabel.tagName === "line") {
              colorLabel.style.stroke = value;
            } else {
              colorLabel.style.fill = value;
            }
          }
        }
      };
      color_picker_default = ColorPicker;
    }
  });

  // node_modules/quill/ui/icon-picker.js
  var IconPicker, icon_picker_default;
  var init_icon_picker = __esm({
    "node_modules/quill/ui/icon-picker.js"() {
      init_picker();
      IconPicker = class extends picker_default {
        constructor(select, icons) {
          super(select);
          this.container.classList.add("ql-icon-picker");
          Array.from(this.container.querySelectorAll(".ql-picker-item")).forEach((item) => {
            item.innerHTML = icons[item.getAttribute("data-value") || ""];
          });
          this.defaultItem = this.container.querySelector(".ql-selected");
          this.selectItem(this.defaultItem);
        }
        selectItem(target, trigger2) {
          super.selectItem(target, trigger2);
          const item = target || this.defaultItem;
          if (item != null) {
            if (this.label.innerHTML === item.innerHTML) return;
            this.label.innerHTML = item.innerHTML;
          }
        }
      };
      icon_picker_default = IconPicker;
    }
  });

  // node_modules/quill/ui/tooltip.js
  var isScrollable, Tooltip, tooltip_default;
  var init_tooltip = __esm({
    "node_modules/quill/ui/tooltip.js"() {
      isScrollable = (el) => {
        const {
          overflowY
        } = getComputedStyle(el, null);
        return overflowY !== "visible" && overflowY !== "clip";
      };
      Tooltip = class {
        constructor(quill, boundsContainer) {
          this.quill = quill;
          this.boundsContainer = boundsContainer || document.body;
          this.root = quill.addContainer("ql-tooltip");
          this.root.innerHTML = this.constructor.TEMPLATE;
          if (isScrollable(this.quill.root)) {
            this.quill.root.addEventListener("scroll", () => {
              this.root.style.marginTop = `${-1 * this.quill.root.scrollTop}px`;
            });
          }
          this.hide();
        }
        hide() {
          this.root.classList.add("ql-hidden");
        }
        position(reference) {
          const left = reference.left + reference.width / 2 - this.root.offsetWidth / 2;
          const top = reference.bottom + this.quill.root.scrollTop;
          this.root.style.left = `${left}px`;
          this.root.style.top = `${top}px`;
          this.root.classList.remove("ql-flip");
          const containerBounds = this.boundsContainer.getBoundingClientRect();
          const rootBounds = this.root.getBoundingClientRect();
          let shift = 0;
          if (rootBounds.right > containerBounds.right) {
            shift = containerBounds.right - rootBounds.right;
            this.root.style.left = `${left + shift}px`;
          }
          if (rootBounds.left < containerBounds.left) {
            shift = containerBounds.left - rootBounds.left;
            this.root.style.left = `${left + shift}px`;
          }
          if (rootBounds.bottom > containerBounds.bottom) {
            const height = rootBounds.bottom - rootBounds.top;
            const verticalShift = reference.bottom - reference.top + height;
            this.root.style.top = `${top - verticalShift}px`;
            this.root.classList.add("ql-flip");
          }
          return shift;
        }
        show() {
          this.root.classList.remove("ql-editing");
          this.root.classList.remove("ql-hidden");
        }
      };
      tooltip_default = Tooltip;
    }
  });

  // node_modules/quill/themes/base.js
  function extractVideoUrl(url) {
    let match2 = url.match(/^(?:(https?):\/\/)?(?:(?:www|m)\.)?youtube\.com\/watch.*v=([a-zA-Z0-9_-]+)/) || url.match(/^(?:(https?):\/\/)?(?:(?:www|m)\.)?youtu\.be\/([a-zA-Z0-9_-]+)/);
    if (match2) {
      return `${match2[1] || "https"}://www.youtube.com/embed/${match2[2]}?showinfo=0`;
    }
    if (match2 = url.match(/^(?:(https?):\/\/)?(?:www\.)?vimeo\.com\/(\d+)/)) {
      return `${match2[1] || "https"}://player.vimeo.com/video/${match2[2]}/`;
    }
    return url;
  }
  function fillSelect(select, values) {
    let defaultValue = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : false;
    values.forEach((value) => {
      const option = document.createElement("option");
      if (value === defaultValue) {
        option.setAttribute("selected", "selected");
      } else {
        option.setAttribute("value", String(value));
      }
      select.appendChild(option);
    });
  }
  var ALIGNS, COLORS, FONTS, HEADERS, SIZES, BaseTheme, BaseTooltip;
  var init_base = __esm({
    "node_modules/quill/themes/base.js"() {
      init_lodash();
      init_emitter();
      init_theme();
      init_color_picker();
      init_icon_picker();
      init_picker();
      init_tooltip();
      ALIGNS = [false, "center", "right", "justify"];
      COLORS = ["#000000", "#e60000", "#ff9900", "#ffff00", "#008a00", "#0066cc", "#9933ff", "#ffffff", "#facccc", "#ffebcc", "#ffffcc", "#cce8cc", "#cce0f5", "#ebd6ff", "#bbbbbb", "#f06666", "#ffc266", "#ffff66", "#66b966", "#66a3e0", "#c285ff", "#888888", "#a10000", "#b26b00", "#b2b200", "#006100", "#0047b2", "#6b24b2", "#444444", "#5c0000", "#663d00", "#666600", "#003700", "#002966", "#3d1466"];
      FONTS = [false, "serif", "monospace"];
      HEADERS = ["1", "2", "3", false];
      SIZES = ["small", false, "large", "huge"];
      BaseTheme = class extends theme_default {
        constructor(quill, options) {
          super(quill, options);
          const listener = (e) => {
            if (!document.body.contains(quill.root)) {
              document.body.removeEventListener("click", listener);
              return;
            }
            if (this.tooltip != null && // @ts-expect-error
            !this.tooltip.root.contains(e.target) && // @ts-expect-error
            document.activeElement !== this.tooltip.textbox && !this.quill.hasFocus()) {
              this.tooltip.hide();
            }
            if (this.pickers != null) {
              this.pickers.forEach((picker) => {
                if (!picker.container.contains(e.target)) {
                  picker.close();
                }
              });
            }
          };
          quill.emitter.listenDOM("click", document.body, listener);
        }
        addModule(name) {
          const module2 = super.addModule(name);
          if (name === "toolbar") {
            this.extendToolbar(module2);
          }
          return module2;
        }
        buildButtons(buttons, icons) {
          Array.from(buttons).forEach((button) => {
            const className = button.getAttribute("class") || "";
            className.split(/\s+/).forEach((name) => {
              if (!name.startsWith("ql-")) return;
              name = name.slice("ql-".length);
              if (icons[name] == null) return;
              if (name === "direction") {
                button.innerHTML = icons[name][""] + icons[name].rtl;
              } else if (typeof icons[name] === "string") {
                button.innerHTML = icons[name];
              } else {
                const value = button.value || "";
                if (value != null && icons[name][value]) {
                  button.innerHTML = icons[name][value];
                }
              }
            });
          });
        }
        buildPickers(selects, icons) {
          this.pickers = Array.from(selects).map((select) => {
            if (select.classList.contains("ql-align")) {
              if (select.querySelector("option") == null) {
                fillSelect(select, ALIGNS);
              }
              if (typeof icons.align === "object") {
                return new icon_picker_default(select, icons.align);
              }
            }
            if (select.classList.contains("ql-background") || select.classList.contains("ql-color")) {
              const format = select.classList.contains("ql-background") ? "background" : "color";
              if (select.querySelector("option") == null) {
                fillSelect(select, COLORS, format === "background" ? "#ffffff" : "#000000");
              }
              return new color_picker_default(select, icons[format]);
            }
            if (select.querySelector("option") == null) {
              if (select.classList.contains("ql-font")) {
                fillSelect(select, FONTS);
              } else if (select.classList.contains("ql-header")) {
                fillSelect(select, HEADERS);
              } else if (select.classList.contains("ql-size")) {
                fillSelect(select, SIZES);
              }
            }
            return new picker_default(select);
          });
          const update = () => {
            this.pickers.forEach((picker) => {
              picker.update();
            });
          };
          this.quill.on(emitter_default.events.EDITOR_CHANGE, update);
        }
      };
      BaseTheme.DEFAULTS = merge_default({}, theme_default.DEFAULTS, {
        modules: {
          toolbar: {
            handlers: {
              formula() {
                this.quill.theme.tooltip.edit("formula");
              },
              image() {
                let fileInput = this.container.querySelector("input.ql-image[type=file]");
                if (fileInput == null) {
                  fileInput = document.createElement("input");
                  fileInput.setAttribute("type", "file");
                  fileInput.setAttribute("accept", this.quill.uploader.options.mimetypes.join(", "));
                  fileInput.classList.add("ql-image");
                  fileInput.addEventListener("change", () => {
                    const range = this.quill.getSelection(true);
                    this.quill.uploader.upload(range, fileInput.files);
                    fileInput.value = "";
                  });
                  this.container.appendChild(fileInput);
                }
                fileInput.click();
              },
              video() {
                this.quill.theme.tooltip.edit("video");
              }
            }
          }
        }
      });
      BaseTooltip = class extends tooltip_default {
        constructor(quill, boundsContainer) {
          super(quill, boundsContainer);
          this.textbox = this.root.querySelector('input[type="text"]');
          this.listen();
        }
        listen() {
          this.textbox.addEventListener("keydown", (event) => {
            if (event.key === "Enter") {
              this.save();
              event.preventDefault();
            } else if (event.key === "Escape") {
              this.cancel();
              event.preventDefault();
            }
          });
        }
        cancel() {
          this.hide();
          this.restoreFocus();
        }
        edit() {
          let mode = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : "link";
          let preview = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : null;
          this.root.classList.remove("ql-hidden");
          this.root.classList.add("ql-editing");
          if (this.textbox == null) return;
          if (preview != null) {
            this.textbox.value = preview;
          } else if (mode !== this.root.getAttribute("data-mode")) {
            this.textbox.value = "";
          }
          const bounds = this.quill.getBounds(this.quill.selection.savedRange);
          if (bounds != null) {
            this.position(bounds);
          }
          this.textbox.select();
          this.textbox.setAttribute("placeholder", this.textbox.getAttribute(`data-${mode}`) || "");
          this.root.setAttribute("data-mode", mode);
        }
        restoreFocus() {
          this.quill.focus({
            preventScroll: true
          });
        }
        save() {
          let {
            value
          } = this.textbox;
          switch (this.root.getAttribute("data-mode")) {
            case "link": {
              const {
                scrollTop
              } = this.quill.root;
              if (this.linkRange) {
                this.quill.formatText(this.linkRange, "link", value, emitter_default.sources.USER);
                delete this.linkRange;
              } else {
                this.restoreFocus();
                this.quill.format("link", value, emitter_default.sources.USER);
              }
              this.quill.root.scrollTop = scrollTop;
              break;
            }
            case "video": {
              value = extractVideoUrl(value);
            }
            case "formula": {
              if (!value) break;
              const range = this.quill.getSelection(true);
              if (range != null) {
                const index = range.index + range.length;
                this.quill.insertEmbed(
                  index,
                  // @ts-expect-error Fix me later
                  this.root.getAttribute("data-mode"),
                  value,
                  emitter_default.sources.USER
                );
                if (this.root.getAttribute("data-mode") === "formula") {
                  this.quill.insertText(index + 1, " ", emitter_default.sources.USER);
                }
                this.quill.setSelection(index + 2, emitter_default.sources.USER);
              }
              break;
            }
            default:
          }
          this.textbox.value = "";
          this.hide();
        }
      };
    }
  });

  // node_modules/quill/themes/bubble.js
  var TOOLBAR_CONFIG, BubbleTooltip, BubbleTheme;
  var init_bubble = __esm({
    "node_modules/quill/themes/bubble.js"() {
      init_lodash();
      init_emitter();
      init_base();
      init_selection();
      init_icons();
      init_quill();
      TOOLBAR_CONFIG = [["bold", "italic", "link"], [{
        header: 1
      }, {
        header: 2
      }, "blockquote"]];
      BubbleTooltip = class extends BaseTooltip {
        static TEMPLATE = ['<span class="ql-tooltip-arrow"></span>', '<div class="ql-tooltip-editor">', '<input type="text" data-formula="e=mc^2" data-link="https://quilljs.com" data-video="Embed URL">', '<a class="ql-close"></a>', "</div>"].join("");
        constructor(quill, bounds) {
          super(quill, bounds);
          this.quill.on(emitter_default.events.EDITOR_CHANGE, (type, range, oldRange, source) => {
            if (type !== emitter_default.events.SELECTION_CHANGE) return;
            if (range != null && range.length > 0 && source === emitter_default.sources.USER) {
              this.show();
              this.root.style.left = "0px";
              this.root.style.width = "";
              this.root.style.width = `${this.root.offsetWidth}px`;
              const lines = this.quill.getLines(range.index, range.length);
              if (lines.length === 1) {
                const bounds2 = this.quill.getBounds(range);
                if (bounds2 != null) {
                  this.position(bounds2);
                }
              } else {
                const lastLine = lines[lines.length - 1];
                const index = this.quill.getIndex(lastLine);
                const length = Math.min(lastLine.length() - 1, range.index + range.length - index);
                const indexBounds = this.quill.getBounds(new Range(index, length));
                if (indexBounds != null) {
                  this.position(indexBounds);
                }
              }
            } else if (document.activeElement !== this.textbox && this.quill.hasFocus()) {
              this.hide();
            }
          });
        }
        listen() {
          super.listen();
          this.root.querySelector(".ql-close").addEventListener("click", () => {
            this.root.classList.remove("ql-editing");
          });
          this.quill.on(emitter_default.events.SCROLL_OPTIMIZE, () => {
            setTimeout(() => {
              if (this.root.classList.contains("ql-hidden")) return;
              const range = this.quill.getSelection();
              if (range != null) {
                const bounds = this.quill.getBounds(range);
                if (bounds != null) {
                  this.position(bounds);
                }
              }
            }, 1);
          });
        }
        cancel() {
          this.show();
        }
        position(reference) {
          const shift = super.position(reference);
          const arrow = this.root.querySelector(".ql-tooltip-arrow");
          arrow.style.marginLeft = "";
          if (shift !== 0) {
            arrow.style.marginLeft = `${-1 * shift - arrow.offsetWidth / 2}px`;
          }
          return shift;
        }
      };
      BubbleTheme = class extends BaseTheme {
        constructor(quill, options) {
          if (options.modules.toolbar != null && options.modules.toolbar.container == null) {
            options.modules.toolbar.container = TOOLBAR_CONFIG;
          }
          super(quill, options);
          this.quill.container.classList.add("ql-bubble");
        }
        extendToolbar(toolbar) {
          this.tooltip = new BubbleTooltip(this.quill, this.options.bounds);
          if (toolbar.container != null) {
            this.tooltip.root.appendChild(toolbar.container);
            this.buildButtons(toolbar.container.querySelectorAll("button"), icons_default);
            this.buildPickers(toolbar.container.querySelectorAll("select"), icons_default);
          }
        }
      };
      BubbleTheme.DEFAULTS = merge_default({}, BaseTheme.DEFAULTS, {
        modules: {
          toolbar: {
            handlers: {
              link(value) {
                if (!value) {
                  this.quill.format("link", false, Quill.sources.USER);
                } else {
                  this.quill.theme.tooltip.edit();
                }
              }
            }
          }
        }
      });
    }
  });

  // node_modules/quill/themes/snow.js
  var TOOLBAR_CONFIG2, SnowTooltip, SnowTheme, snow_default;
  var init_snow = __esm({
    "node_modules/quill/themes/snow.js"() {
      init_lodash();
      init_emitter();
      init_base();
      init_link();
      init_selection();
      init_icons();
      init_quill();
      TOOLBAR_CONFIG2 = [[{
        header: ["1", "2", "3", false]
      }], ["bold", "italic", "underline", "link"], [{
        list: "ordered"
      }, {
        list: "bullet"
      }], ["clean"]];
      SnowTooltip = class extends BaseTooltip {
        static TEMPLATE = ['<a class="ql-preview" rel="noopener noreferrer" target="_blank" href="about:blank"></a>', '<input type="text" data-formula="e=mc^2" data-link="https://quilljs.com" data-video="Embed URL">', '<a class="ql-action"></a>', '<a class="ql-remove"></a>'].join("");
        preview = this.root.querySelector("a.ql-preview");
        listen() {
          super.listen();
          this.root.querySelector("a.ql-action").addEventListener("click", (event) => {
            if (this.root.classList.contains("ql-editing")) {
              this.save();
            } else {
              this.edit("link", this.preview.textContent);
            }
            event.preventDefault();
          });
          this.root.querySelector("a.ql-remove").addEventListener("click", (event) => {
            if (this.linkRange != null) {
              const range = this.linkRange;
              this.restoreFocus();
              this.quill.formatText(range, "link", false, emitter_default.sources.USER);
              delete this.linkRange;
            }
            event.preventDefault();
            this.hide();
          });
          this.quill.on(emitter_default.events.SELECTION_CHANGE, (range, oldRange, source) => {
            if (range == null) return;
            if (range.length === 0 && source === emitter_default.sources.USER) {
              const [link, offset] = this.quill.scroll.descendant(Link, range.index);
              if (link != null) {
                this.linkRange = new Range(range.index - offset, link.length());
                const preview = Link.formats(link.domNode);
                this.preview.textContent = preview;
                this.preview.setAttribute("href", preview);
                this.show();
                const bounds = this.quill.getBounds(this.linkRange);
                if (bounds != null) {
                  this.position(bounds);
                }
                return;
              }
            } else {
              delete this.linkRange;
            }
            this.hide();
          });
        }
        show() {
          super.show();
          this.root.removeAttribute("data-mode");
        }
      };
      SnowTheme = class extends BaseTheme {
        constructor(quill, options) {
          if (options.modules.toolbar != null && options.modules.toolbar.container == null) {
            options.modules.toolbar.container = TOOLBAR_CONFIG2;
          }
          super(quill, options);
          this.quill.container.classList.add("ql-snow");
        }
        extendToolbar(toolbar) {
          if (toolbar.container != null) {
            toolbar.container.classList.add("ql-snow");
            this.buildButtons(toolbar.container.querySelectorAll("button"), icons_default);
            this.buildPickers(toolbar.container.querySelectorAll("select"), icons_default);
            this.tooltip = new SnowTooltip(this.quill, this.options.bounds);
            if (toolbar.container.querySelector(".ql-link")) {
              this.quill.keyboard.addBinding({
                key: "k",
                shortKey: true
              }, (_range, context) => {
                toolbar.handlers.link.call(toolbar, !context.format.link);
              });
            }
          }
        }
      };
      SnowTheme.DEFAULTS = merge_default({}, BaseTheme.DEFAULTS, {
        modules: {
          toolbar: {
            handlers: {
              link(value) {
                if (value) {
                  const range = this.quill.getSelection();
                  if (range == null || range.length === 0) return;
                  let preview = this.quill.getText(range);
                  if (/^\S+@\S+\.\S+$/.test(preview) && preview.indexOf("mailto:") !== 0) {
                    preview = `mailto:${preview}`;
                  }
                  const {
                    tooltip
                  } = this.quill.theme;
                  tooltip.edit("link", preview);
                } else {
                  this.quill.format("link", false, Quill.sources.USER);
                }
              }
            }
          }
        }
      });
      snow_default = SnowTheme;
    }
  });

  // node_modules/quill/quill.js
  var quill_default;
  var init_quill2 = __esm({
    "node_modules/quill/quill.js"() {
      init_core();
      init_align();
      init_direction();
      init_indent();
      init_blockquote();
      init_header();
      init_list();
      init_background();
      init_color();
      init_font();
      init_size();
      init_bold();
      init_italic();
      init_link();
      init_script();
      init_strike();
      init_underline();
      init_formula();
      init_image();
      init_video();
      init_code();
      init_syntax();
      init_table2();
      init_toolbar();
      init_icons();
      init_picker();
      init_color_picker();
      init_icon_picker();
      init_tooltip();
      init_bubble();
      init_snow();
      init_core();
      core_default.register({
        "attributors/attribute/direction": DirectionAttribute,
        "attributors/class/align": AlignClass,
        "attributors/class/background": BackgroundClass,
        "attributors/class/color": ColorClass,
        "attributors/class/direction": DirectionClass,
        "attributors/class/font": FontClass,
        "attributors/class/size": SizeClass,
        "attributors/style/align": AlignStyle,
        "attributors/style/background": BackgroundStyle,
        "attributors/style/color": ColorStyle,
        "attributors/style/direction": DirectionStyle,
        "attributors/style/font": FontStyle,
        "attributors/style/size": SizeStyle
      }, true);
      core_default.register({
        "formats/align": AlignClass,
        "formats/direction": DirectionClass,
        "formats/indent": indent_default,
        "formats/background": BackgroundStyle,
        "formats/color": ColorStyle,
        "formats/font": FontClass,
        "formats/size": SizeClass,
        "formats/blockquote": blockquote_default,
        "formats/code-block": CodeBlock,
        "formats/header": header_default,
        "formats/list": ListItem,
        "formats/bold": bold_default,
        "formats/code": Code,
        "formats/italic": italic_default,
        "formats/link": Link,
        "formats/script": script_default,
        "formats/strike": strike_default,
        "formats/underline": underline_default,
        "formats/formula": formula_default,
        "formats/image": image_default,
        "formats/video": video_default,
        "modules/syntax": Syntax,
        "modules/table": table_default,
        "modules/toolbar": Toolbar,
        "themes/bubble": BubbleTheme,
        "themes/snow": snow_default,
        "ui/icons": icons_default,
        "ui/picker": picker_default,
        "ui/icon-picker": icon_picker_default,
        "ui/color-picker": color_picker_default,
        "ui/tooltip": tooltip_default
      }, true);
      quill_default = core_default;
    }
  });

  // node_modules/quill/dist/quill.snow.css
  var init_quill_snow = __esm({
    "node_modules/quill/dist/quill.snow.css"() {
    }
  });

  // resources/js/presupuesto-nota-ejecucion.js
  var presupuesto_nota_ejecucion_exports = {};
  __export(presupuesto_nota_ejecucion_exports, {
    iniciarEditorNotaEjecucion: () => iniciarEditorNotaEjecucion
  });
  function iniciarEditorNotaEjecucion(elemento, operaciones, alEditar, {
    etiqueta = "titulo-nota-ejecucion",
    placeholder = "Escribe las notas de ejecuci\xF3n para el cliente\u2026"
  } = {}) {
    const editor = new quill_default(elemento, {
      theme: "snow",
      placeholder,
      formats: ["bold", "italic", "list", "color"],
      modules: { toolbar: ["bold", "italic", { color: [] }, { list: "ordered" }, { list: "bullet" }] }
    });
    editor.root.setAttribute("aria-labelledby", etiqueta);
    editor.setContents(operaciones, "silent");
    editor.on("text-change", () => {
      alEditar(editor.getText().trim() === "" ? [] : editor.getContents().ops);
    });
  }
  var init_presupuesto_nota_ejecucion = __esm({
    "resources/js/presupuesto-nota-ejecucion.js"() {
      init_quill2();
      init_quill_snow();
    }
  });

  // node_modules/axios/lib/helpers/bind.js
  function bind(fn, thisArg) {
    return function wrap() {
      return fn.apply(thisArg, arguments);
    };
  }

  // node_modules/axios/lib/utils.js
  var { toString } = Object.prototype;
  var { getPrototypeOf } = Object;
  var { iterator, toStringTag } = Symbol;
  var kindOf = /* @__PURE__ */ ((cache) => (thing) => {
    const str = toString.call(thing);
    return cache[str] || (cache[str] = str.slice(8, -1).toLowerCase());
  })(/* @__PURE__ */ Object.create(null));
  var kindOfTest = (type) => {
    type = type.toLowerCase();
    return (thing) => kindOf(thing) === type;
  };
  var typeOfTest = (type) => (thing) => typeof thing === type;
  var { isArray } = Array;
  var isUndefined = typeOfTest("undefined");
  function isBuffer(val) {
    return val !== null && !isUndefined(val) && val.constructor !== null && !isUndefined(val.constructor) && isFunction(val.constructor.isBuffer) && val.constructor.isBuffer(val);
  }
  var isArrayBuffer = kindOfTest("ArrayBuffer");
  function isArrayBufferView(val) {
    let result;
    if (typeof ArrayBuffer !== "undefined" && ArrayBuffer.isView) {
      result = ArrayBuffer.isView(val);
    } else {
      result = val && val.buffer && isArrayBuffer(val.buffer);
    }
    return result;
  }
  var isString = typeOfTest("string");
  var isFunction = typeOfTest("function");
  var isNumber = typeOfTest("number");
  var isObject = (thing) => thing !== null && typeof thing === "object";
  var isBoolean = (thing) => thing === true || thing === false;
  var isPlainObject = (val) => {
    if (kindOf(val) !== "object") {
      return false;
    }
    const prototype3 = getPrototypeOf(val);
    return (prototype3 === null || prototype3 === Object.prototype || Object.getPrototypeOf(prototype3) === null) && !(toStringTag in val) && !(iterator in val);
  };
  var isEmptyObject = (val) => {
    if (!isObject(val) || isBuffer(val)) {
      return false;
    }
    try {
      return Object.keys(val).length === 0 && Object.getPrototypeOf(val) === Object.prototype;
    } catch (e) {
      return false;
    }
  };
  var isDate = kindOfTest("Date");
  var isFile = kindOfTest("File");
  var isBlob = kindOfTest("Blob");
  var isFileList = kindOfTest("FileList");
  var isStream = (val) => isObject(val) && isFunction(val.pipe);
  var isFormData = (thing) => {
    let kind;
    return thing && (typeof FormData === "function" && thing instanceof FormData || isFunction(thing.append) && ((kind = kindOf(thing)) === "formdata" || // detect form-data instance
    kind === "object" && isFunction(thing.toString) && thing.toString() === "[object FormData]"));
  };
  var isURLSearchParams = kindOfTest("URLSearchParams");
  var [isReadableStream, isRequest, isResponse, isHeaders] = ["ReadableStream", "Request", "Response", "Headers"].map(kindOfTest);
  var trim = (str) => str.trim ? str.trim() : str.replace(/^[\s\uFEFF\xA0]+|[\s\uFEFF\xA0]+$/g, "");
  function forEach(obj, fn, { allOwnKeys = false } = {}) {
    if (obj === null || typeof obj === "undefined") {
      return;
    }
    let i;
    let l;
    if (typeof obj !== "object") {
      obj = [obj];
    }
    if (isArray(obj)) {
      for (i = 0, l = obj.length; i < l; i++) {
        fn.call(null, obj[i], i, obj);
      }
    } else {
      if (isBuffer(obj)) {
        return;
      }
      const keys2 = allOwnKeys ? Object.getOwnPropertyNames(obj) : Object.keys(obj);
      const len = keys2.length;
      let key;
      for (i = 0; i < len; i++) {
        key = keys2[i];
        fn.call(null, obj[key], key, obj);
      }
    }
  }
  function findKey(obj, key) {
    if (isBuffer(obj)) {
      return null;
    }
    key = key.toLowerCase();
    const keys2 = Object.keys(obj);
    let i = keys2.length;
    let _key;
    while (i-- > 0) {
      _key = keys2[i];
      if (key === _key.toLowerCase()) {
        return _key;
      }
    }
    return null;
  }
  var _global = (() => {
    if (typeof globalThis !== "undefined") return globalThis;
    return typeof self !== "undefined" ? self : typeof window !== "undefined" ? window : global;
  })();
  var isContextDefined = (context) => !isUndefined(context) && context !== _global;
  function merge() {
    const { caseless, skipUndefined } = isContextDefined(this) && this || {};
    const result = {};
    const assignValue2 = (val, key) => {
      const targetKey = caseless && findKey(result, key) || key;
      if (isPlainObject(result[targetKey]) && isPlainObject(val)) {
        result[targetKey] = merge(result[targetKey], val);
      } else if (isPlainObject(val)) {
        result[targetKey] = merge({}, val);
      } else if (isArray(val)) {
        result[targetKey] = val.slice();
      } else if (!skipUndefined || !isUndefined(val)) {
        result[targetKey] = val;
      }
    };
    for (let i = 0, l = arguments.length; i < l; i++) {
      arguments[i] && forEach(arguments[i], assignValue2);
    }
    return result;
  }
  var extend = (a, b, thisArg, { allOwnKeys } = {}) => {
    forEach(b, (val, key) => {
      if (thisArg && isFunction(val)) {
        a[key] = bind(val, thisArg);
      } else {
        a[key] = val;
      }
    }, { allOwnKeys });
    return a;
  };
  var stripBOM = (content) => {
    if (content.charCodeAt(0) === 65279) {
      content = content.slice(1);
    }
    return content;
  };
  var inherits = (constructor, superConstructor, props, descriptors2) => {
    constructor.prototype = Object.create(superConstructor.prototype, descriptors2);
    constructor.prototype.constructor = constructor;
    Object.defineProperty(constructor, "super", {
      value: superConstructor.prototype
    });
    props && Object.assign(constructor.prototype, props);
  };
  var toFlatObject = (sourceObj, destObj, filter2, propFilter) => {
    let props;
    let i;
    let prop;
    const merged = {};
    destObj = destObj || {};
    if (sourceObj == null) return destObj;
    do {
      props = Object.getOwnPropertyNames(sourceObj);
      i = props.length;
      while (i-- > 0) {
        prop = props[i];
        if ((!propFilter || propFilter(prop, sourceObj, destObj)) && !merged[prop]) {
          destObj[prop] = sourceObj[prop];
          merged[prop] = true;
        }
      }
      sourceObj = filter2 !== false && getPrototypeOf(sourceObj);
    } while (sourceObj && (!filter2 || filter2(sourceObj, destObj)) && sourceObj !== Object.prototype);
    return destObj;
  };
  var endsWith = (str, searchString, position) => {
    str = String(str);
    if (position === void 0 || position > str.length) {
      position = str.length;
    }
    position -= searchString.length;
    const lastIndex = str.indexOf(searchString, position);
    return lastIndex !== -1 && lastIndex === position;
  };
  var toArray = (thing) => {
    if (!thing) return null;
    if (isArray(thing)) return thing;
    let i = thing.length;
    if (!isNumber(i)) return null;
    const arr = new Array(i);
    while (i-- > 0) {
      arr[i] = thing[i];
    }
    return arr;
  };
  var isTypedArray = /* @__PURE__ */ ((TypedArray) => {
    return (thing) => {
      return TypedArray && thing instanceof TypedArray;
    };
  })(typeof Uint8Array !== "undefined" && getPrototypeOf(Uint8Array));
  var forEachEntry = (obj, fn) => {
    const generator = obj && obj[iterator];
    const _iterator = generator.call(obj);
    let result;
    while ((result = _iterator.next()) && !result.done) {
      const pair = result.value;
      fn.call(obj, pair[0], pair[1]);
    }
  };
  var matchAll = (regExp, str) => {
    let matches;
    const arr = [];
    while ((matches = regExp.exec(str)) !== null) {
      arr.push(matches);
    }
    return arr;
  };
  var isHTMLForm = kindOfTest("HTMLFormElement");
  var toCamelCase = (str) => {
    return str.toLowerCase().replace(
      /[-_\s]([a-z\d])(\w*)/g,
      function replacer(m, p1, p2) {
        return p1.toUpperCase() + p2;
      }
    );
  };
  var hasOwnProperty = (({ hasOwnProperty: hasOwnProperty16 }) => (obj, prop) => hasOwnProperty16.call(obj, prop))(Object.prototype);
  var isRegExp = kindOfTest("RegExp");
  var reduceDescriptors = (obj, reducer) => {
    const descriptors2 = Object.getOwnPropertyDescriptors(obj);
    const reducedDescriptors = {};
    forEach(descriptors2, (descriptor, name) => {
      let ret;
      if ((ret = reducer(descriptor, name, obj)) !== false) {
        reducedDescriptors[name] = ret || descriptor;
      }
    });
    Object.defineProperties(obj, reducedDescriptors);
  };
  var freezeMethods = (obj) => {
    reduceDescriptors(obj, (descriptor, name) => {
      if (isFunction(obj) && ["arguments", "caller", "callee"].indexOf(name) !== -1) {
        return false;
      }
      const value = obj[name];
      if (!isFunction(value)) return;
      descriptor.enumerable = false;
      if ("writable" in descriptor) {
        descriptor.writable = false;
        return;
      }
      if (!descriptor.set) {
        descriptor.set = () => {
          throw Error("Can not rewrite read-only method '" + name + "'");
        };
      }
    });
  };
  var toObjectSet = (arrayOrString, delimiter) => {
    const obj = {};
    const define = (arr) => {
      arr.forEach((value) => {
        obj[value] = true;
      });
    };
    isArray(arrayOrString) ? define(arrayOrString) : define(String(arrayOrString).split(delimiter));
    return obj;
  };
  var noop = () => {
  };
  var toFiniteNumber = (value, defaultValue) => {
    return value != null && Number.isFinite(value = +value) ? value : defaultValue;
  };
  function isSpecCompliantForm(thing) {
    return !!(thing && isFunction(thing.append) && thing[toStringTag] === "FormData" && thing[iterator]);
  }
  var toJSONObject = (obj) => {
    const stack = new Array(10);
    const visit = (source, i) => {
      if (isObject(source)) {
        if (stack.indexOf(source) >= 0) {
          return;
        }
        if (isBuffer(source)) {
          return source;
        }
        if (!("toJSON" in source)) {
          stack[i] = source;
          const target = isArray(source) ? [] : {};
          forEach(source, (value, key) => {
            const reducedValue = visit(value, i + 1);
            !isUndefined(reducedValue) && (target[key] = reducedValue);
          });
          stack[i] = void 0;
          return target;
        }
      }
      return source;
    };
    return visit(obj, 0);
  };
  var isAsyncFn = kindOfTest("AsyncFunction");
  var isThenable = (thing) => thing && (isObject(thing) || isFunction(thing)) && isFunction(thing.then) && isFunction(thing.catch);
  var _setImmediate = ((setImmediateSupported, postMessageSupported) => {
    if (setImmediateSupported) {
      return setImmediate;
    }
    return postMessageSupported ? ((token, callbacks) => {
      _global.addEventListener("message", ({ source, data: data2 }) => {
        if (source === _global && data2 === token) {
          callbacks.length && callbacks.shift()();
        }
      }, false);
      return (cb) => {
        callbacks.push(cb);
        _global.postMessage(token, "*");
      };
    })(`axios@${Math.random()}`, []) : (cb) => setTimeout(cb);
  })(
    typeof setImmediate === "function",
    isFunction(_global.postMessage)
  );
  var asap = typeof queueMicrotask !== "undefined" ? queueMicrotask.bind(_global) : typeof process !== "undefined" && process.nextTick || _setImmediate;
  var isIterable = (thing) => thing != null && isFunction(thing[iterator]);
  var utils_default = {
    isArray,
    isArrayBuffer,
    isBuffer,
    isFormData,
    isArrayBufferView,
    isString,
    isNumber,
    isBoolean,
    isObject,
    isPlainObject,
    isEmptyObject,
    isReadableStream,
    isRequest,
    isResponse,
    isHeaders,
    isUndefined,
    isDate,
    isFile,
    isBlob,
    isRegExp,
    isFunction,
    isStream,
    isURLSearchParams,
    isTypedArray,
    isFileList,
    forEach,
    merge,
    extend,
    trim,
    stripBOM,
    inherits,
    toFlatObject,
    kindOf,
    kindOfTest,
    endsWith,
    toArray,
    forEachEntry,
    matchAll,
    isHTMLForm,
    hasOwnProperty,
    hasOwnProp: hasOwnProperty,
    // an alias to avoid ESLint no-prototype-builtins detection
    reduceDescriptors,
    freezeMethods,
    toObjectSet,
    toCamelCase,
    noop,
    toFiniteNumber,
    findKey,
    global: _global,
    isContextDefined,
    isSpecCompliantForm,
    toJSONObject,
    isAsyncFn,
    isThenable,
    setImmediate: _setImmediate,
    asap,
    isIterable
  };

  // node_modules/axios/lib/core/AxiosError.js
  function AxiosError(message, code, config4, request, response) {
    Error.call(this);
    if (Error.captureStackTrace) {
      Error.captureStackTrace(this, this.constructor);
    } else {
      this.stack = new Error().stack;
    }
    this.message = message;
    this.name = "AxiosError";
    code && (this.code = code);
    config4 && (this.config = config4);
    request && (this.request = request);
    if (response) {
      this.response = response;
      this.status = response.status ? response.status : null;
    }
  }
  utils_default.inherits(AxiosError, Error, {
    toJSON: function toJSON() {
      return {
        // Standard
        message: this.message,
        name: this.name,
        // Microsoft
        description: this.description,
        number: this.number,
        // Mozilla
        fileName: this.fileName,
        lineNumber: this.lineNumber,
        columnNumber: this.columnNumber,
        stack: this.stack,
        // Axios
        config: utils_default.toJSONObject(this.config),
        code: this.code,
        status: this.status
      };
    }
  });
  var prototype = AxiosError.prototype;
  var descriptors = {};
  [
    "ERR_BAD_OPTION_VALUE",
    "ERR_BAD_OPTION",
    "ECONNABORTED",
    "ETIMEDOUT",
    "ERR_NETWORK",
    "ERR_FR_TOO_MANY_REDIRECTS",
    "ERR_DEPRECATED",
    "ERR_BAD_RESPONSE",
    "ERR_BAD_REQUEST",
    "ERR_CANCELED",
    "ERR_NOT_SUPPORT",
    "ERR_INVALID_URL"
    // eslint-disable-next-line func-names
  ].forEach((code) => {
    descriptors[code] = { value: code };
  });
  Object.defineProperties(AxiosError, descriptors);
  Object.defineProperty(prototype, "isAxiosError", { value: true });
  AxiosError.from = (error2, code, config4, request, response, customProps) => {
    const axiosError = Object.create(prototype);
    utils_default.toFlatObject(error2, axiosError, function filter2(obj) {
      return obj !== Error.prototype;
    }, (prop) => {
      return prop !== "isAxiosError";
    });
    const msg = error2 && error2.message ? error2.message : "Error";
    const errCode = code == null && error2 ? error2.code : code;
    AxiosError.call(axiosError, msg, errCode, config4, request, response);
    if (error2 && axiosError.cause == null) {
      Object.defineProperty(axiosError, "cause", { value: error2, configurable: true });
    }
    axiosError.name = error2 && error2.name || "Error";
    customProps && Object.assign(axiosError, customProps);
    return axiosError;
  };
  var AxiosError_default = AxiosError;

  // node_modules/axios/lib/helpers/null.js
  var null_default = null;

  // node_modules/axios/lib/helpers/toFormData.js
  function isVisitable(thing) {
    return utils_default.isPlainObject(thing) || utils_default.isArray(thing);
  }
  function removeBrackets(key) {
    return utils_default.endsWith(key, "[]") ? key.slice(0, -2) : key;
  }
  function renderKey(path, key, dots) {
    if (!path) return key;
    return path.concat(key).map(function each(token, i) {
      token = removeBrackets(token);
      return !dots && i ? "[" + token + "]" : token;
    }).join(dots ? "." : "");
  }
  function isFlatArray(arr) {
    return utils_default.isArray(arr) && !arr.some(isVisitable);
  }
  var predicates = utils_default.toFlatObject(utils_default, {}, null, function filter(prop) {
    return /^is[A-Z]/.test(prop);
  });
  function toFormData(obj, formData, options) {
    if (!utils_default.isObject(obj)) {
      throw new TypeError("target must be an object");
    }
    formData = formData || new (null_default || FormData)();
    options = utils_default.toFlatObject(options, {
      metaTokens: true,
      dots: false,
      indexes: false
    }, false, function defined(option, source) {
      return !utils_default.isUndefined(source[option]);
    });
    const metaTokens = options.metaTokens;
    const visitor = options.visitor || defaultVisitor;
    const dots = options.dots;
    const indexes = options.indexes;
    const _Blob = options.Blob || typeof Blob !== "undefined" && Blob;
    const useBlob = _Blob && utils_default.isSpecCompliantForm(formData);
    if (!utils_default.isFunction(visitor)) {
      throw new TypeError("visitor must be a function");
    }
    function convertValue(value) {
      if (value === null) return "";
      if (utils_default.isDate(value)) {
        return value.toISOString();
      }
      if (utils_default.isBoolean(value)) {
        return value.toString();
      }
      if (!useBlob && utils_default.isBlob(value)) {
        throw new AxiosError_default("Blob is not supported. Use a Buffer instead.");
      }
      if (utils_default.isArrayBuffer(value) || utils_default.isTypedArray(value)) {
        return useBlob && typeof Blob === "function" ? new Blob([value]) : Buffer.from(value);
      }
      return value;
    }
    function defaultVisitor(value, key, path) {
      let arr = value;
      if (value && !path && typeof value === "object") {
        if (utils_default.endsWith(key, "{}")) {
          key = metaTokens ? key : key.slice(0, -2);
          value = JSON.stringify(value);
        } else if (utils_default.isArray(value) && isFlatArray(value) || (utils_default.isFileList(value) || utils_default.endsWith(key, "[]")) && (arr = utils_default.toArray(value))) {
          key = removeBrackets(key);
          arr.forEach(function each(el, index) {
            !(utils_default.isUndefined(el) || el === null) && formData.append(
              // eslint-disable-next-line no-nested-ternary
              indexes === true ? renderKey([key], index, dots) : indexes === null ? key : key + "[]",
              convertValue(el)
            );
          });
          return false;
        }
      }
      if (isVisitable(value)) {
        return true;
      }
      formData.append(renderKey(path, key, dots), convertValue(value));
      return false;
    }
    const stack = [];
    const exposedHelpers = Object.assign(predicates, {
      defaultVisitor,
      convertValue,
      isVisitable
    });
    function build(value, path) {
      if (utils_default.isUndefined(value)) return;
      if (stack.indexOf(value) !== -1) {
        throw Error("Circular reference detected in " + path.join("."));
      }
      stack.push(value);
      utils_default.forEach(value, function each(el, key) {
        const result = !(utils_default.isUndefined(el) || el === null) && visitor.call(
          formData,
          el,
          utils_default.isString(key) ? key.trim() : key,
          path,
          exposedHelpers
        );
        if (result === true) {
          build(el, path ? path.concat(key) : [key]);
        }
      });
      stack.pop();
    }
    if (!utils_default.isObject(obj)) {
      throw new TypeError("data must be an object");
    }
    build(obj);
    return formData;
  }
  var toFormData_default = toFormData;

  // node_modules/axios/lib/helpers/AxiosURLSearchParams.js
  function encode(str) {
    const charMap = {
      "!": "%21",
      "'": "%27",
      "(": "%28",
      ")": "%29",
      "~": "%7E",
      "%20": "+",
      "%00": "\0"
    };
    return encodeURIComponent(str).replace(/[!'()~]|%20|%00/g, function replacer(match2) {
      return charMap[match2];
    });
  }
  function AxiosURLSearchParams(params, options) {
    this._pairs = [];
    params && toFormData_default(params, this, options);
  }
  var prototype2 = AxiosURLSearchParams.prototype;
  prototype2.append = function append(name, value) {
    this._pairs.push([name, value]);
  };
  prototype2.toString = function toString2(encoder) {
    const _encode = encoder ? function(value) {
      return encoder.call(this, value, encode);
    } : encode;
    return this._pairs.map(function each(pair) {
      return _encode(pair[0]) + "=" + _encode(pair[1]);
    }, "").join("&");
  };
  var AxiosURLSearchParams_default = AxiosURLSearchParams;

  // node_modules/axios/lib/helpers/buildURL.js
  function encode2(val) {
    return encodeURIComponent(val).replace(/%3A/gi, ":").replace(/%24/g, "$").replace(/%2C/gi, ",").replace(/%20/g, "+");
  }
  function buildURL(url, params, options) {
    if (!params) {
      return url;
    }
    const _encode = options && options.encode || encode2;
    if (utils_default.isFunction(options)) {
      options = {
        serialize: options
      };
    }
    const serializeFn = options && options.serialize;
    let serializedParams;
    if (serializeFn) {
      serializedParams = serializeFn(params, options);
    } else {
      serializedParams = utils_default.isURLSearchParams(params) ? params.toString() : new AxiosURLSearchParams_default(params, options).toString(_encode);
    }
    if (serializedParams) {
      const hashmarkIndex = url.indexOf("#");
      if (hashmarkIndex !== -1) {
        url = url.slice(0, hashmarkIndex);
      }
      url += (url.indexOf("?") === -1 ? "?" : "&") + serializedParams;
    }
    return url;
  }

  // node_modules/axios/lib/core/InterceptorManager.js
  var InterceptorManager = class {
    constructor() {
      this.handlers = [];
    }
    /**
     * Add a new interceptor to the stack
     *
     * @param {Function} fulfilled The function to handle `then` for a `Promise`
     * @param {Function} rejected The function to handle `reject` for a `Promise`
     *
     * @return {Number} An ID used to remove interceptor later
     */
    use(fulfilled, rejected, options) {
      this.handlers.push({
        fulfilled,
        rejected,
        synchronous: options ? options.synchronous : false,
        runWhen: options ? options.runWhen : null
      });
      return this.handlers.length - 1;
    }
    /**
     * Remove an interceptor from the stack
     *
     * @param {Number} id The ID that was returned by `use`
     *
     * @returns {void}
     */
    eject(id) {
      if (this.handlers[id]) {
        this.handlers[id] = null;
      }
    }
    /**
     * Clear all interceptors from the stack
     *
     * @returns {void}
     */
    clear() {
      if (this.handlers) {
        this.handlers = [];
      }
    }
    /**
     * Iterate over all the registered interceptors
     *
     * This method is particularly useful for skipping over any
     * interceptors that may have become `null` calling `eject`.
     *
     * @param {Function} fn The function to call for each interceptor
     *
     * @returns {void}
     */
    forEach(fn) {
      utils_default.forEach(this.handlers, function forEachHandler(h) {
        if (h !== null) {
          fn(h);
        }
      });
    }
  };
  var InterceptorManager_default = InterceptorManager;

  // node_modules/axios/lib/defaults/transitional.js
  var transitional_default = {
    silentJSONParsing: true,
    forcedJSONParsing: true,
    clarifyTimeoutError: false
  };

  // node_modules/axios/lib/platform/browser/classes/URLSearchParams.js
  var URLSearchParams_default = typeof URLSearchParams !== "undefined" ? URLSearchParams : AxiosURLSearchParams_default;

  // node_modules/axios/lib/platform/browser/classes/FormData.js
  var FormData_default = typeof FormData !== "undefined" ? FormData : null;

  // node_modules/axios/lib/platform/browser/classes/Blob.js
  var Blob_default = typeof Blob !== "undefined" ? Blob : null;

  // node_modules/axios/lib/platform/browser/index.js
  var browser_default = {
    isBrowser: true,
    classes: {
      URLSearchParams: URLSearchParams_default,
      FormData: FormData_default,
      Blob: Blob_default
    },
    protocols: ["http", "https", "file", "blob", "url", "data"]
  };

  // node_modules/axios/lib/platform/common/utils.js
  var utils_exports = {};
  __export(utils_exports, {
    hasBrowserEnv: () => hasBrowserEnv,
    hasStandardBrowserEnv: () => hasStandardBrowserEnv,
    hasStandardBrowserWebWorkerEnv: () => hasStandardBrowserWebWorkerEnv,
    navigator: () => _navigator,
    origin: () => origin
  });
  var hasBrowserEnv = typeof window !== "undefined" && typeof document !== "undefined";
  var _navigator = typeof navigator === "object" && navigator || void 0;
  var hasStandardBrowserEnv = hasBrowserEnv && (!_navigator || ["ReactNative", "NativeScript", "NS"].indexOf(_navigator.product) < 0);
  var hasStandardBrowserWebWorkerEnv = (() => {
    return typeof WorkerGlobalScope !== "undefined" && // eslint-disable-next-line no-undef
    self instanceof WorkerGlobalScope && typeof self.importScripts === "function";
  })();
  var origin = hasBrowserEnv && window.location.href || "http://localhost";

  // node_modules/axios/lib/platform/index.js
  var platform_default = {
    ...utils_exports,
    ...browser_default
  };

  // node_modules/axios/lib/helpers/toURLEncodedForm.js
  function toURLEncodedForm(data2, options) {
    return toFormData_default(data2, new platform_default.classes.URLSearchParams(), {
      visitor: function(value, key, path, helpers) {
        if (platform_default.isNode && utils_default.isBuffer(value)) {
          this.append(key, value.toString("base64"));
          return false;
        }
        return helpers.defaultVisitor.apply(this, arguments);
      },
      ...options
    });
  }

  // node_modules/axios/lib/helpers/formDataToJSON.js
  function parsePropPath(name) {
    return utils_default.matchAll(/\w+|\[(\w*)]/g, name).map((match2) => {
      return match2[0] === "[]" ? "" : match2[1] || match2[0];
    });
  }
  function arrayToObject(arr) {
    const obj = {};
    const keys2 = Object.keys(arr);
    let i;
    const len = keys2.length;
    let key;
    for (i = 0; i < len; i++) {
      key = keys2[i];
      obj[key] = arr[key];
    }
    return obj;
  }
  function formDataToJSON(formData) {
    function buildPath(path, value, target, index) {
      let name = path[index++];
      if (name === "__proto__") return true;
      const isNumericKey = Number.isFinite(+name);
      const isLast = index >= path.length;
      name = !name && utils_default.isArray(target) ? target.length : name;
      if (isLast) {
        if (utils_default.hasOwnProp(target, name)) {
          target[name] = [target[name], value];
        } else {
          target[name] = value;
        }
        return !isNumericKey;
      }
      if (!target[name] || !utils_default.isObject(target[name])) {
        target[name] = [];
      }
      const result = buildPath(path, value, target[name], index);
      if (result && utils_default.isArray(target[name])) {
        target[name] = arrayToObject(target[name]);
      }
      return !isNumericKey;
    }
    if (utils_default.isFormData(formData) && utils_default.isFunction(formData.entries)) {
      const obj = {};
      utils_default.forEachEntry(formData, (name, value) => {
        buildPath(parsePropPath(name), value, obj, 0);
      });
      return obj;
    }
    return null;
  }
  var formDataToJSON_default = formDataToJSON;

  // node_modules/axios/lib/defaults/index.js
  function stringifySafely(rawValue, parser, encoder) {
    if (utils_default.isString(rawValue)) {
      try {
        (parser || JSON.parse)(rawValue);
        return utils_default.trim(rawValue);
      } catch (e) {
        if (e.name !== "SyntaxError") {
          throw e;
        }
      }
    }
    return (encoder || JSON.stringify)(rawValue);
  }
  var defaults = {
    transitional: transitional_default,
    adapter: ["xhr", "http", "fetch"],
    transformRequest: [function transformRequest(data2, headers) {
      const contentType = headers.getContentType() || "";
      const hasJSONContentType = contentType.indexOf("application/json") > -1;
      const isObjectPayload = utils_default.isObject(data2);
      if (isObjectPayload && utils_default.isHTMLForm(data2)) {
        data2 = new FormData(data2);
      }
      const isFormData2 = utils_default.isFormData(data2);
      if (isFormData2) {
        return hasJSONContentType ? JSON.stringify(formDataToJSON_default(data2)) : data2;
      }
      if (utils_default.isArrayBuffer(data2) || utils_default.isBuffer(data2) || utils_default.isStream(data2) || utils_default.isFile(data2) || utils_default.isBlob(data2) || utils_default.isReadableStream(data2)) {
        return data2;
      }
      if (utils_default.isArrayBufferView(data2)) {
        return data2.buffer;
      }
      if (utils_default.isURLSearchParams(data2)) {
        headers.setContentType("application/x-www-form-urlencoded;charset=utf-8", false);
        return data2.toString();
      }
      let isFileList2;
      if (isObjectPayload) {
        if (contentType.indexOf("application/x-www-form-urlencoded") > -1) {
          return toURLEncodedForm(data2, this.formSerializer).toString();
        }
        if ((isFileList2 = utils_default.isFileList(data2)) || contentType.indexOf("multipart/form-data") > -1) {
          const _FormData = this.env && this.env.FormData;
          return toFormData_default(
            isFileList2 ? { "files[]": data2 } : data2,
            _FormData && new _FormData(),
            this.formSerializer
          );
        }
      }
      if (isObjectPayload || hasJSONContentType) {
        headers.setContentType("application/json", false);
        return stringifySafely(data2);
      }
      return data2;
    }],
    transformResponse: [function transformResponse(data2) {
      const transitional2 = this.transitional || defaults.transitional;
      const forcedJSONParsing = transitional2 && transitional2.forcedJSONParsing;
      const JSONRequested = this.responseType === "json";
      if (utils_default.isResponse(data2) || utils_default.isReadableStream(data2)) {
        return data2;
      }
      if (data2 && utils_default.isString(data2) && (forcedJSONParsing && !this.responseType || JSONRequested)) {
        const silentJSONParsing = transitional2 && transitional2.silentJSONParsing;
        const strictJSONParsing = !silentJSONParsing && JSONRequested;
        try {
          return JSON.parse(data2, this.parseReviver);
        } catch (e) {
          if (strictJSONParsing) {
            if (e.name === "SyntaxError") {
              throw AxiosError_default.from(e, AxiosError_default.ERR_BAD_RESPONSE, this, null, this.response);
            }
            throw e;
          }
        }
      }
      return data2;
    }],
    /**
     * A timeout in milliseconds to abort a request. If set to 0 (default) a
     * timeout is not created.
     */
    timeout: 0,
    xsrfCookieName: "XSRF-TOKEN",
    xsrfHeaderName: "X-XSRF-TOKEN",
    maxContentLength: -1,
    maxBodyLength: -1,
    env: {
      FormData: platform_default.classes.FormData,
      Blob: platform_default.classes.Blob
    },
    validateStatus: function validateStatus(status) {
      return status >= 200 && status < 300;
    },
    headers: {
      common: {
        "Accept": "application/json, text/plain, */*",
        "Content-Type": void 0
      }
    }
  };
  utils_default.forEach(["delete", "get", "head", "post", "put", "patch"], (method) => {
    defaults.headers[method] = {};
  });
  var defaults_default = defaults;

  // node_modules/axios/lib/helpers/parseHeaders.js
  var ignoreDuplicateOf = utils_default.toObjectSet([
    "age",
    "authorization",
    "content-length",
    "content-type",
    "etag",
    "expires",
    "from",
    "host",
    "if-modified-since",
    "if-unmodified-since",
    "last-modified",
    "location",
    "max-forwards",
    "proxy-authorization",
    "referer",
    "retry-after",
    "user-agent"
  ]);
  var parseHeaders_default = (rawHeaders) => {
    const parsed = {};
    let key;
    let val;
    let i;
    rawHeaders && rawHeaders.split("\n").forEach(function parser(line) {
      i = line.indexOf(":");
      key = line.substring(0, i).trim().toLowerCase();
      val = line.substring(i + 1).trim();
      if (!key || parsed[key] && ignoreDuplicateOf[key]) {
        return;
      }
      if (key === "set-cookie") {
        if (parsed[key]) {
          parsed[key].push(val);
        } else {
          parsed[key] = [val];
        }
      } else {
        parsed[key] = parsed[key] ? parsed[key] + ", " + val : val;
      }
    });
    return parsed;
  };

  // node_modules/axios/lib/core/AxiosHeaders.js
  var $internals = Symbol("internals");
  function normalizeHeader(header) {
    return header && String(header).trim().toLowerCase();
  }
  function normalizeValue(value) {
    if (value === false || value == null) {
      return value;
    }
    return utils_default.isArray(value) ? value.map(normalizeValue) : String(value);
  }
  function parseTokens(str) {
    const tokens = /* @__PURE__ */ Object.create(null);
    const tokensRE = /([^\s,;=]+)\s*(?:=\s*([^,;]+))?/g;
    let match2;
    while (match2 = tokensRE.exec(str)) {
      tokens[match2[1]] = match2[2];
    }
    return tokens;
  }
  var isValidHeaderName = (str) => /^[-_a-zA-Z0-9^`|~,!#$%&'*+.]+$/.test(str.trim());
  function matchHeaderValue(context, value, header, filter2, isHeaderNameFilter) {
    if (utils_default.isFunction(filter2)) {
      return filter2.call(this, value, header);
    }
    if (isHeaderNameFilter) {
      value = header;
    }
    if (!utils_default.isString(value)) return;
    if (utils_default.isString(filter2)) {
      return value.indexOf(filter2) !== -1;
    }
    if (utils_default.isRegExp(filter2)) {
      return filter2.test(value);
    }
  }
  function formatHeader(header) {
    return header.trim().toLowerCase().replace(/([a-z\d])(\w*)/g, (w, char, str) => {
      return char.toUpperCase() + str;
    });
  }
  function buildAccessors(obj, header) {
    const accessorName = utils_default.toCamelCase(" " + header);
    ["get", "set", "has"].forEach((methodName) => {
      Object.defineProperty(obj, methodName + accessorName, {
        value: function(arg1, arg2, arg3) {
          return this[methodName].call(this, header, arg1, arg2, arg3);
        },
        configurable: true
      });
    });
  }
  var AxiosHeaders = class {
    constructor(headers) {
      headers && this.set(headers);
    }
    set(header, valueOrRewrite, rewrite) {
      const self2 = this;
      function setHeader(_value, _header, _rewrite) {
        const lHeader = normalizeHeader(_header);
        if (!lHeader) {
          throw new Error("header name must be a non-empty string");
        }
        const key = utils_default.findKey(self2, lHeader);
        if (!key || self2[key] === void 0 || _rewrite === true || _rewrite === void 0 && self2[key] !== false) {
          self2[key || _header] = normalizeValue(_value);
        }
      }
      const setHeaders = (headers, _rewrite) => utils_default.forEach(headers, (_value, _header) => setHeader(_value, _header, _rewrite));
      if (utils_default.isPlainObject(header) || header instanceof this.constructor) {
        setHeaders(header, valueOrRewrite);
      } else if (utils_default.isString(header) && (header = header.trim()) && !isValidHeaderName(header)) {
        setHeaders(parseHeaders_default(header), valueOrRewrite);
      } else if (utils_default.isObject(header) && utils_default.isIterable(header)) {
        let obj = {}, dest, key;
        for (const entry of header) {
          if (!utils_default.isArray(entry)) {
            throw TypeError("Object iterator must return a key-value pair");
          }
          obj[key = entry[0]] = (dest = obj[key]) ? utils_default.isArray(dest) ? [...dest, entry[1]] : [dest, entry[1]] : entry[1];
        }
        setHeaders(obj, valueOrRewrite);
      } else {
        header != null && setHeader(valueOrRewrite, header, rewrite);
      }
      return this;
    }
    get(header, parser) {
      header = normalizeHeader(header);
      if (header) {
        const key = utils_default.findKey(this, header);
        if (key) {
          const value = this[key];
          if (!parser) {
            return value;
          }
          if (parser === true) {
            return parseTokens(value);
          }
          if (utils_default.isFunction(parser)) {
            return parser.call(this, value, key);
          }
          if (utils_default.isRegExp(parser)) {
            return parser.exec(value);
          }
          throw new TypeError("parser must be boolean|regexp|function");
        }
      }
    }
    has(header, matcher) {
      header = normalizeHeader(header);
      if (header) {
        const key = utils_default.findKey(this, header);
        return !!(key && this[key] !== void 0 && (!matcher || matchHeaderValue(this, this[key], key, matcher)));
      }
      return false;
    }
    delete(header, matcher) {
      const self2 = this;
      let deleted = false;
      function deleteHeader(_header) {
        _header = normalizeHeader(_header);
        if (_header) {
          const key = utils_default.findKey(self2, _header);
          if (key && (!matcher || matchHeaderValue(self2, self2[key], key, matcher))) {
            delete self2[key];
            deleted = true;
          }
        }
      }
      if (utils_default.isArray(header)) {
        header.forEach(deleteHeader);
      } else {
        deleteHeader(header);
      }
      return deleted;
    }
    clear(matcher) {
      const keys2 = Object.keys(this);
      let i = keys2.length;
      let deleted = false;
      while (i--) {
        const key = keys2[i];
        if (!matcher || matchHeaderValue(this, this[key], key, matcher, true)) {
          delete this[key];
          deleted = true;
        }
      }
      return deleted;
    }
    normalize(format) {
      const self2 = this;
      const headers = {};
      utils_default.forEach(this, (value, header) => {
        const key = utils_default.findKey(headers, header);
        if (key) {
          self2[key] = normalizeValue(value);
          delete self2[header];
          return;
        }
        const normalized = format ? formatHeader(header) : String(header).trim();
        if (normalized !== header) {
          delete self2[header];
        }
        self2[normalized] = normalizeValue(value);
        headers[normalized] = true;
      });
      return this;
    }
    concat(...targets) {
      return this.constructor.concat(this, ...targets);
    }
    toJSON(asStrings) {
      const obj = /* @__PURE__ */ Object.create(null);
      utils_default.forEach(this, (value, header) => {
        value != null && value !== false && (obj[header] = asStrings && utils_default.isArray(value) ? value.join(", ") : value);
      });
      return obj;
    }
    [Symbol.iterator]() {
      return Object.entries(this.toJSON())[Symbol.iterator]();
    }
    toString() {
      return Object.entries(this.toJSON()).map(([header, value]) => header + ": " + value).join("\n");
    }
    getSetCookie() {
      return this.get("set-cookie") || [];
    }
    get [Symbol.toStringTag]() {
      return "AxiosHeaders";
    }
    static from(thing) {
      return thing instanceof this ? thing : new this(thing);
    }
    static concat(first, ...targets) {
      const computed = new this(first);
      targets.forEach((target) => computed.set(target));
      return computed;
    }
    static accessor(header) {
      const internals = this[$internals] = this[$internals] = {
        accessors: {}
      };
      const accessors = internals.accessors;
      const prototype3 = this.prototype;
      function defineAccessor(_header) {
        const lHeader = normalizeHeader(_header);
        if (!accessors[lHeader]) {
          buildAccessors(prototype3, _header);
          accessors[lHeader] = true;
        }
      }
      utils_default.isArray(header) ? header.forEach(defineAccessor) : defineAccessor(header);
      return this;
    }
  };
  AxiosHeaders.accessor(["Content-Type", "Content-Length", "Accept", "Accept-Encoding", "User-Agent", "Authorization"]);
  utils_default.reduceDescriptors(AxiosHeaders.prototype, ({ value }, key) => {
    let mapped = key[0].toUpperCase() + key.slice(1);
    return {
      get: () => value,
      set(headerValue) {
        this[mapped] = headerValue;
      }
    };
  });
  utils_default.freezeMethods(AxiosHeaders);
  var AxiosHeaders_default = AxiosHeaders;

  // node_modules/axios/lib/core/transformData.js
  function transformData(fns, response) {
    const config4 = this || defaults_default;
    const context = response || config4;
    const headers = AxiosHeaders_default.from(context.headers);
    let data2 = context.data;
    utils_default.forEach(fns, function transform(fn) {
      data2 = fn.call(config4, data2, headers.normalize(), response ? response.status : void 0);
    });
    headers.normalize();
    return data2;
  }

  // node_modules/axios/lib/cancel/isCancel.js
  function isCancel(value) {
    return !!(value && value.__CANCEL__);
  }

  // node_modules/axios/lib/cancel/CanceledError.js
  function CanceledError(message, config4, request) {
    AxiosError_default.call(this, message == null ? "canceled" : message, AxiosError_default.ERR_CANCELED, config4, request);
    this.name = "CanceledError";
  }
  utils_default.inherits(CanceledError, AxiosError_default, {
    __CANCEL__: true
  });
  var CanceledError_default = CanceledError;

  // node_modules/axios/lib/core/settle.js
  function settle(resolve, reject, response) {
    const validateStatus2 = response.config.validateStatus;
    if (!response.status || !validateStatus2 || validateStatus2(response.status)) {
      resolve(response);
    } else {
      reject(new AxiosError_default(
        "Request failed with status code " + response.status,
        [AxiosError_default.ERR_BAD_REQUEST, AxiosError_default.ERR_BAD_RESPONSE][Math.floor(response.status / 100) - 4],
        response.config,
        response.request,
        response
      ));
    }
  }

  // node_modules/axios/lib/helpers/parseProtocol.js
  function parseProtocol(url) {
    const match2 = /^([-+\w]{1,25})(:?\/\/|:)/.exec(url);
    return match2 && match2[1] || "";
  }

  // node_modules/axios/lib/helpers/speedometer.js
  function speedometer(samplesCount, min) {
    samplesCount = samplesCount || 10;
    const bytes = new Array(samplesCount);
    const timestamps = new Array(samplesCount);
    let head = 0;
    let tail = 0;
    let firstSampleTS;
    min = min !== void 0 ? min : 1e3;
    return function push(chunkLength) {
      const now = Date.now();
      const startedAt = timestamps[tail];
      if (!firstSampleTS) {
        firstSampleTS = now;
      }
      bytes[head] = chunkLength;
      timestamps[head] = now;
      let i = tail;
      let bytesCount = 0;
      while (i !== head) {
        bytesCount += bytes[i++];
        i = i % samplesCount;
      }
      head = (head + 1) % samplesCount;
      if (head === tail) {
        tail = (tail + 1) % samplesCount;
      }
      if (now - firstSampleTS < min) {
        return;
      }
      const passed = startedAt && now - startedAt;
      return passed ? Math.round(bytesCount * 1e3 / passed) : void 0;
    };
  }
  var speedometer_default = speedometer;

  // node_modules/axios/lib/helpers/throttle.js
  function throttle(fn, freq) {
    let timestamp = 0;
    let threshold = 1e3 / freq;
    let lastArgs;
    let timer;
    const invoke = (args, now = Date.now()) => {
      timestamp = now;
      lastArgs = null;
      if (timer) {
        clearTimeout(timer);
        timer = null;
      }
      fn(...args);
    };
    const throttled = (...args) => {
      const now = Date.now();
      const passed = now - timestamp;
      if (passed >= threshold) {
        invoke(args, now);
      } else {
        lastArgs = args;
        if (!timer) {
          timer = setTimeout(() => {
            timer = null;
            invoke(lastArgs);
          }, threshold - passed);
        }
      }
    };
    const flush = () => lastArgs && invoke(lastArgs);
    return [throttled, flush];
  }
  var throttle_default = throttle;

  // node_modules/axios/lib/helpers/progressEventReducer.js
  var progressEventReducer = (listener, isDownloadStream, freq = 3) => {
    let bytesNotified = 0;
    const _speedometer = speedometer_default(50, 250);
    return throttle_default((e) => {
      const loaded = e.loaded;
      const total = e.lengthComputable ? e.total : void 0;
      const progressBytes = loaded - bytesNotified;
      const rate = _speedometer(progressBytes);
      const inRange = loaded <= total;
      bytesNotified = loaded;
      const data2 = {
        loaded,
        total,
        progress: total ? loaded / total : void 0,
        bytes: progressBytes,
        rate: rate ? rate : void 0,
        estimated: rate && total && inRange ? (total - loaded) / rate : void 0,
        event: e,
        lengthComputable: total != null,
        [isDownloadStream ? "download" : "upload"]: true
      };
      listener(data2);
    }, freq);
  };
  var progressEventDecorator = (total, throttled) => {
    const lengthComputable = total != null;
    return [(loaded) => throttled[0]({
      lengthComputable,
      total,
      loaded
    }), throttled[1]];
  };
  var asyncDecorator = (fn) => (...args) => utils_default.asap(() => fn(...args));

  // node_modules/axios/lib/helpers/isURLSameOrigin.js
  var isURLSameOrigin_default = platform_default.hasStandardBrowserEnv ? /* @__PURE__ */ ((origin2, isMSIE) => (url) => {
    url = new URL(url, platform_default.origin);
    return origin2.protocol === url.protocol && origin2.host === url.host && (isMSIE || origin2.port === url.port);
  })(
    new URL(platform_default.origin),
    platform_default.navigator && /(msie|trident)/i.test(platform_default.navigator.userAgent)
  ) : () => true;

  // node_modules/axios/lib/helpers/cookies.js
  var cookies_default = platform_default.hasStandardBrowserEnv ? (
    // Standard browser envs support document.cookie
    {
      write(name, value, expires, path, domain, secure, sameSite) {
        if (typeof document === "undefined") return;
        const cookie = [`${name}=${encodeURIComponent(value)}`];
        if (utils_default.isNumber(expires)) {
          cookie.push(`expires=${new Date(expires).toUTCString()}`);
        }
        if (utils_default.isString(path)) {
          cookie.push(`path=${path}`);
        }
        if (utils_default.isString(domain)) {
          cookie.push(`domain=${domain}`);
        }
        if (secure === true) {
          cookie.push("secure");
        }
        if (utils_default.isString(sameSite)) {
          cookie.push(`SameSite=${sameSite}`);
        }
        document.cookie = cookie.join("; ");
      },
      read(name) {
        if (typeof document === "undefined") return null;
        const match2 = document.cookie.match(new RegExp("(?:^|; )" + name + "=([^;]*)"));
        return match2 ? decodeURIComponent(match2[1]) : null;
      },
      remove(name) {
        this.write(name, "", Date.now() - 864e5, "/");
      }
    }
  ) : (
    // Non-standard browser env (web workers, react-native) lack needed support.
    {
      write() {
      },
      read() {
        return null;
      },
      remove() {
      }
    }
  );

  // node_modules/axios/lib/helpers/isAbsoluteURL.js
  function isAbsoluteURL(url) {
    return /^([a-z][a-z\d+\-.]*:)?\/\//i.test(url);
  }

  // node_modules/axios/lib/helpers/combineURLs.js
  function combineURLs(baseURL, relativeURL) {
    return relativeURL ? baseURL.replace(/\/?\/$/, "") + "/" + relativeURL.replace(/^\/+/, "") : baseURL;
  }

  // node_modules/axios/lib/core/buildFullPath.js
  function buildFullPath(baseURL, requestedURL, allowAbsoluteUrls) {
    let isRelativeUrl = !isAbsoluteURL(requestedURL);
    if (baseURL && (isRelativeUrl || allowAbsoluteUrls == false)) {
      return combineURLs(baseURL, requestedURL);
    }
    return requestedURL;
  }

  // node_modules/axios/lib/core/mergeConfig.js
  var headersToObject = (thing) => thing instanceof AxiosHeaders_default ? { ...thing } : thing;
  function mergeConfig(config1, config22) {
    config22 = config22 || {};
    const config4 = {};
    function getMergedValue(target, source, prop, caseless) {
      if (utils_default.isPlainObject(target) && utils_default.isPlainObject(source)) {
        return utils_default.merge.call({ caseless }, target, source);
      } else if (utils_default.isPlainObject(source)) {
        return utils_default.merge({}, source);
      } else if (utils_default.isArray(source)) {
        return source.slice();
      }
      return source;
    }
    function mergeDeepProperties(a, b, prop, caseless) {
      if (!utils_default.isUndefined(b)) {
        return getMergedValue(a, b, prop, caseless);
      } else if (!utils_default.isUndefined(a)) {
        return getMergedValue(void 0, a, prop, caseless);
      }
    }
    function valueFromConfig2(a, b) {
      if (!utils_default.isUndefined(b)) {
        return getMergedValue(void 0, b);
      }
    }
    function defaultToConfig2(a, b) {
      if (!utils_default.isUndefined(b)) {
        return getMergedValue(void 0, b);
      } else if (!utils_default.isUndefined(a)) {
        return getMergedValue(void 0, a);
      }
    }
    function mergeDirectKeys(a, b, prop) {
      if (prop in config22) {
        return getMergedValue(a, b);
      } else if (prop in config1) {
        return getMergedValue(void 0, a);
      }
    }
    const mergeMap = {
      url: valueFromConfig2,
      method: valueFromConfig2,
      data: valueFromConfig2,
      baseURL: defaultToConfig2,
      transformRequest: defaultToConfig2,
      transformResponse: defaultToConfig2,
      paramsSerializer: defaultToConfig2,
      timeout: defaultToConfig2,
      timeoutMessage: defaultToConfig2,
      withCredentials: defaultToConfig2,
      withXSRFToken: defaultToConfig2,
      adapter: defaultToConfig2,
      responseType: defaultToConfig2,
      xsrfCookieName: defaultToConfig2,
      xsrfHeaderName: defaultToConfig2,
      onUploadProgress: defaultToConfig2,
      onDownloadProgress: defaultToConfig2,
      decompress: defaultToConfig2,
      maxContentLength: defaultToConfig2,
      maxBodyLength: defaultToConfig2,
      beforeRedirect: defaultToConfig2,
      transport: defaultToConfig2,
      httpAgent: defaultToConfig2,
      httpsAgent: defaultToConfig2,
      cancelToken: defaultToConfig2,
      socketPath: defaultToConfig2,
      responseEncoding: defaultToConfig2,
      validateStatus: mergeDirectKeys,
      headers: (a, b, prop) => mergeDeepProperties(headersToObject(a), headersToObject(b), prop, true)
    };
    utils_default.forEach(Object.keys({ ...config1, ...config22 }), function computeConfigValue(prop) {
      const merge3 = mergeMap[prop] || mergeDeepProperties;
      const configValue = merge3(config1[prop], config22[prop], prop);
      utils_default.isUndefined(configValue) && merge3 !== mergeDirectKeys || (config4[prop] = configValue);
    });
    return config4;
  }

  // node_modules/axios/lib/helpers/resolveConfig.js
  var resolveConfig_default = (config4) => {
    const newConfig = mergeConfig({}, config4);
    let { data: data2, withXSRFToken, xsrfHeaderName, xsrfCookieName, headers, auth } = newConfig;
    newConfig.headers = headers = AxiosHeaders_default.from(headers);
    newConfig.url = buildURL(buildFullPath(newConfig.baseURL, newConfig.url, newConfig.allowAbsoluteUrls), config4.params, config4.paramsSerializer);
    if (auth) {
      headers.set(
        "Authorization",
        "Basic " + btoa((auth.username || "") + ":" + (auth.password ? unescape(encodeURIComponent(auth.password)) : ""))
      );
    }
    if (utils_default.isFormData(data2)) {
      if (platform_default.hasStandardBrowserEnv || platform_default.hasStandardBrowserWebWorkerEnv) {
        headers.setContentType(void 0);
      } else if (utils_default.isFunction(data2.getHeaders)) {
        const formHeaders = data2.getHeaders();
        const allowedHeaders = ["content-type", "content-length"];
        Object.entries(formHeaders).forEach(([key, val]) => {
          if (allowedHeaders.includes(key.toLowerCase())) {
            headers.set(key, val);
          }
        });
      }
    }
    if (platform_default.hasStandardBrowserEnv) {
      withXSRFToken && utils_default.isFunction(withXSRFToken) && (withXSRFToken = withXSRFToken(newConfig));
      if (withXSRFToken || withXSRFToken !== false && isURLSameOrigin_default(newConfig.url)) {
        const xsrfValue = xsrfHeaderName && xsrfCookieName && cookies_default.read(xsrfCookieName);
        if (xsrfValue) {
          headers.set(xsrfHeaderName, xsrfValue);
        }
      }
    }
    return newConfig;
  };

  // node_modules/axios/lib/adapters/xhr.js
  var isXHRAdapterSupported = typeof XMLHttpRequest !== "undefined";
  var xhr_default = isXHRAdapterSupported && function(config4) {
    return new Promise(function dispatchXhrRequest(resolve, reject) {
      const _config = resolveConfig_default(config4);
      let requestData = _config.data;
      const requestHeaders = AxiosHeaders_default.from(_config.headers).normalize();
      let { responseType, onUploadProgress, onDownloadProgress } = _config;
      let onCanceled;
      let uploadThrottled, downloadThrottled;
      let flushUpload, flushDownload;
      function done() {
        flushUpload && flushUpload();
        flushDownload && flushDownload();
        _config.cancelToken && _config.cancelToken.unsubscribe(onCanceled);
        _config.signal && _config.signal.removeEventListener("abort", onCanceled);
      }
      let request = new XMLHttpRequest();
      request.open(_config.method.toUpperCase(), _config.url, true);
      request.timeout = _config.timeout;
      function onloadend() {
        if (!request) {
          return;
        }
        const responseHeaders = AxiosHeaders_default.from(
          "getAllResponseHeaders" in request && request.getAllResponseHeaders()
        );
        const responseData = !responseType || responseType === "text" || responseType === "json" ? request.responseText : request.response;
        const response = {
          data: responseData,
          status: request.status,
          statusText: request.statusText,
          headers: responseHeaders,
          config: config4,
          request
        };
        settle(function _resolve(value) {
          resolve(value);
          done();
        }, function _reject(err) {
          reject(err);
          done();
        }, response);
        request = null;
      }
      if ("onloadend" in request) {
        request.onloadend = onloadend;
      } else {
        request.onreadystatechange = function handleLoad() {
          if (!request || request.readyState !== 4) {
            return;
          }
          if (request.status === 0 && !(request.responseURL && request.responseURL.indexOf("file:") === 0)) {
            return;
          }
          setTimeout(onloadend);
        };
      }
      request.onabort = function handleAbort() {
        if (!request) {
          return;
        }
        reject(new AxiosError_default("Request aborted", AxiosError_default.ECONNABORTED, config4, request));
        request = null;
      };
      request.onerror = function handleError2(event) {
        const msg = event && event.message ? event.message : "Network Error";
        const err = new AxiosError_default(msg, AxiosError_default.ERR_NETWORK, config4, request);
        err.event = event || null;
        reject(err);
        request = null;
      };
      request.ontimeout = function handleTimeout() {
        let timeoutErrorMessage = _config.timeout ? "timeout of " + _config.timeout + "ms exceeded" : "timeout exceeded";
        const transitional2 = _config.transitional || transitional_default;
        if (_config.timeoutErrorMessage) {
          timeoutErrorMessage = _config.timeoutErrorMessage;
        }
        reject(new AxiosError_default(
          timeoutErrorMessage,
          transitional2.clarifyTimeoutError ? AxiosError_default.ETIMEDOUT : AxiosError_default.ECONNABORTED,
          config4,
          request
        ));
        request = null;
      };
      requestData === void 0 && requestHeaders.setContentType(null);
      if ("setRequestHeader" in request) {
        utils_default.forEach(requestHeaders.toJSON(), function setRequestHeader(val, key) {
          request.setRequestHeader(key, val);
        });
      }
      if (!utils_default.isUndefined(_config.withCredentials)) {
        request.withCredentials = !!_config.withCredentials;
      }
      if (responseType && responseType !== "json") {
        request.responseType = _config.responseType;
      }
      if (onDownloadProgress) {
        [downloadThrottled, flushDownload] = progressEventReducer(onDownloadProgress, true);
        request.addEventListener("progress", downloadThrottled);
      }
      if (onUploadProgress && request.upload) {
        [uploadThrottled, flushUpload] = progressEventReducer(onUploadProgress);
        request.upload.addEventListener("progress", uploadThrottled);
        request.upload.addEventListener("loadend", flushUpload);
      }
      if (_config.cancelToken || _config.signal) {
        onCanceled = (cancel) => {
          if (!request) {
            return;
          }
          reject(!cancel || cancel.type ? new CanceledError_default(null, config4, request) : cancel);
          request.abort();
          request = null;
        };
        _config.cancelToken && _config.cancelToken.subscribe(onCanceled);
        if (_config.signal) {
          _config.signal.aborted ? onCanceled() : _config.signal.addEventListener("abort", onCanceled);
        }
      }
      const protocol = parseProtocol(_config.url);
      if (protocol && platform_default.protocols.indexOf(protocol) === -1) {
        reject(new AxiosError_default("Unsupported protocol " + protocol + ":", AxiosError_default.ERR_BAD_REQUEST, config4));
        return;
      }
      request.send(requestData || null);
    });
  };

  // node_modules/axios/lib/helpers/composeSignals.js
  var composeSignals = (signals, timeout) => {
    const { length } = signals = signals ? signals.filter(Boolean) : [];
    if (timeout || length) {
      let controller = new AbortController();
      let aborted;
      const onabort = function(reason) {
        if (!aborted) {
          aborted = true;
          unsubscribe();
          const err = reason instanceof Error ? reason : this.reason;
          controller.abort(err instanceof AxiosError_default ? err : new CanceledError_default(err instanceof Error ? err.message : err));
        }
      };
      let timer = timeout && setTimeout(() => {
        timer = null;
        onabort(new AxiosError_default(`timeout ${timeout} of ms exceeded`, AxiosError_default.ETIMEDOUT));
      }, timeout);
      const unsubscribe = () => {
        if (signals) {
          timer && clearTimeout(timer);
          timer = null;
          signals.forEach((signal2) => {
            signal2.unsubscribe ? signal2.unsubscribe(onabort) : signal2.removeEventListener("abort", onabort);
          });
          signals = null;
        }
      };
      signals.forEach((signal2) => signal2.addEventListener("abort", onabort));
      const { signal } = controller;
      signal.unsubscribe = () => utils_default.asap(unsubscribe);
      return signal;
    }
  };
  var composeSignals_default = composeSignals;

  // node_modules/axios/lib/helpers/trackStream.js
  var streamChunk = function* (chunk, chunkSize) {
    let len = chunk.byteLength;
    if (!chunkSize || len < chunkSize) {
      yield chunk;
      return;
    }
    let pos = 0;
    let end;
    while (pos < len) {
      end = pos + chunkSize;
      yield chunk.slice(pos, end);
      pos = end;
    }
  };
  var readBytes = async function* (iterable, chunkSize) {
    for await (const chunk of readStream(iterable)) {
      yield* streamChunk(chunk, chunkSize);
    }
  };
  var readStream = async function* (stream) {
    if (stream[Symbol.asyncIterator]) {
      yield* stream;
      return;
    }
    const reader = stream.getReader();
    try {
      for (; ; ) {
        const { done, value } = await reader.read();
        if (done) {
          break;
        }
        yield value;
      }
    } finally {
      await reader.cancel();
    }
  };
  var trackStream = (stream, chunkSize, onProgress, onFinish) => {
    const iterator2 = readBytes(stream, chunkSize);
    let bytes = 0;
    let done;
    let _onFinish = (e) => {
      if (!done) {
        done = true;
        onFinish && onFinish(e);
      }
    };
    return new ReadableStream({
      async pull(controller) {
        try {
          const { done: done2, value } = await iterator2.next();
          if (done2) {
            _onFinish();
            controller.close();
            return;
          }
          let len = value.byteLength;
          if (onProgress) {
            let loadedBytes = bytes += len;
            onProgress(loadedBytes);
          }
          controller.enqueue(new Uint8Array(value));
        } catch (err) {
          _onFinish(err);
          throw err;
        }
      },
      cancel(reason) {
        _onFinish(reason);
        return iterator2.return();
      }
    }, {
      highWaterMark: 2
    });
  };

  // node_modules/axios/lib/adapters/fetch.js
  var DEFAULT_CHUNK_SIZE = 64 * 1024;
  var { isFunction: isFunction2 } = utils_default;
  var globalFetchAPI = (({ Request, Response }) => ({
    Request,
    Response
  }))(utils_default.global);
  var {
    ReadableStream: ReadableStream2,
    TextEncoder
  } = utils_default.global;
  var test = (fn, ...args) => {
    try {
      return !!fn(...args);
    } catch (e) {
      return false;
    }
  };
  var factory = (env) => {
    env = utils_default.merge.call({
      skipUndefined: true
    }, globalFetchAPI, env);
    const { fetch: envFetch, Request, Response } = env;
    const isFetchSupported = envFetch ? isFunction2(envFetch) : typeof fetch === "function";
    const isRequestSupported = isFunction2(Request);
    const isResponseSupported = isFunction2(Response);
    if (!isFetchSupported) {
      return false;
    }
    const isReadableStreamSupported = isFetchSupported && isFunction2(ReadableStream2);
    const encodeText = isFetchSupported && (typeof TextEncoder === "function" ? /* @__PURE__ */ ((encoder) => (str) => encoder.encode(str))(new TextEncoder()) : async (str) => new Uint8Array(await new Request(str).arrayBuffer()));
    const supportsRequestStream = isRequestSupported && isReadableStreamSupported && test(() => {
      let duplexAccessed = false;
      const hasContentType = new Request(platform_default.origin, {
        body: new ReadableStream2(),
        method: "POST",
        get duplex() {
          duplexAccessed = true;
          return "half";
        }
      }).headers.has("Content-Type");
      return duplexAccessed && !hasContentType;
    });
    const supportsResponseStream = isResponseSupported && isReadableStreamSupported && test(() => utils_default.isReadableStream(new Response("").body));
    const resolvers = {
      stream: supportsResponseStream && ((res) => res.body)
    };
    isFetchSupported && (() => {
      ["text", "arrayBuffer", "blob", "formData", "stream"].forEach((type) => {
        !resolvers[type] && (resolvers[type] = (res, config4) => {
          let method = res && res[type];
          if (method) {
            return method.call(res);
          }
          throw new AxiosError_default(`Response type '${type}' is not supported`, AxiosError_default.ERR_NOT_SUPPORT, config4);
        });
      });
    })();
    const getBodyLength = async (body) => {
      if (body == null) {
        return 0;
      }
      if (utils_default.isBlob(body)) {
        return body.size;
      }
      if (utils_default.isSpecCompliantForm(body)) {
        const _request = new Request(platform_default.origin, {
          method: "POST",
          body
        });
        return (await _request.arrayBuffer()).byteLength;
      }
      if (utils_default.isArrayBufferView(body) || utils_default.isArrayBuffer(body)) {
        return body.byteLength;
      }
      if (utils_default.isURLSearchParams(body)) {
        body = body + "";
      }
      if (utils_default.isString(body)) {
        return (await encodeText(body)).byteLength;
      }
    };
    const resolveBodyLength = async (headers, body) => {
      const length = utils_default.toFiniteNumber(headers.getContentLength());
      return length == null ? getBodyLength(body) : length;
    };
    return async (config4) => {
      let {
        url,
        method,
        data: data2,
        signal,
        cancelToken,
        timeout,
        onDownloadProgress,
        onUploadProgress,
        responseType,
        headers,
        withCredentials = "same-origin",
        fetchOptions
      } = resolveConfig_default(config4);
      let _fetch = envFetch || fetch;
      responseType = responseType ? (responseType + "").toLowerCase() : "text";
      let composedSignal = composeSignals_default([signal, cancelToken && cancelToken.toAbortSignal()], timeout);
      let request = null;
      const unsubscribe = composedSignal && composedSignal.unsubscribe && (() => {
        composedSignal.unsubscribe();
      });
      let requestContentLength;
      try {
        if (onUploadProgress && supportsRequestStream && method !== "get" && method !== "head" && (requestContentLength = await resolveBodyLength(headers, data2)) !== 0) {
          let _request = new Request(url, {
            method: "POST",
            body: data2,
            duplex: "half"
          });
          let contentTypeHeader;
          if (utils_default.isFormData(data2) && (contentTypeHeader = _request.headers.get("content-type"))) {
            headers.setContentType(contentTypeHeader);
          }
          if (_request.body) {
            const [onProgress, flush] = progressEventDecorator(
              requestContentLength,
              progressEventReducer(asyncDecorator(onUploadProgress))
            );
            data2 = trackStream(_request.body, DEFAULT_CHUNK_SIZE, onProgress, flush);
          }
        }
        if (!utils_default.isString(withCredentials)) {
          withCredentials = withCredentials ? "include" : "omit";
        }
        const isCredentialsSupported = isRequestSupported && "credentials" in Request.prototype;
        const resolvedOptions = {
          ...fetchOptions,
          signal: composedSignal,
          method: method.toUpperCase(),
          headers: headers.normalize().toJSON(),
          body: data2,
          duplex: "half",
          credentials: isCredentialsSupported ? withCredentials : void 0
        };
        request = isRequestSupported && new Request(url, resolvedOptions);
        let response = await (isRequestSupported ? _fetch(request, fetchOptions) : _fetch(url, resolvedOptions));
        const isStreamResponse = supportsResponseStream && (responseType === "stream" || responseType === "response");
        if (supportsResponseStream && (onDownloadProgress || isStreamResponse && unsubscribe)) {
          const options = {};
          ["status", "statusText", "headers"].forEach((prop) => {
            options[prop] = response[prop];
          });
          const responseContentLength = utils_default.toFiniteNumber(response.headers.get("content-length"));
          const [onProgress, flush] = onDownloadProgress && progressEventDecorator(
            responseContentLength,
            progressEventReducer(asyncDecorator(onDownloadProgress), true)
          ) || [];
          response = new Response(
            trackStream(response.body, DEFAULT_CHUNK_SIZE, onProgress, () => {
              flush && flush();
              unsubscribe && unsubscribe();
            }),
            options
          );
        }
        responseType = responseType || "text";
        let responseData = await resolvers[utils_default.findKey(resolvers, responseType) || "text"](response, config4);
        !isStreamResponse && unsubscribe && unsubscribe();
        return await new Promise((resolve, reject) => {
          settle(resolve, reject, {
            data: responseData,
            headers: AxiosHeaders_default.from(response.headers),
            status: response.status,
            statusText: response.statusText,
            config: config4,
            request
          });
        });
      } catch (err) {
        unsubscribe && unsubscribe();
        if (err && err.name === "TypeError" && /Load failed|fetch/i.test(err.message)) {
          throw Object.assign(
            new AxiosError_default("Network Error", AxiosError_default.ERR_NETWORK, config4, request),
            {
              cause: err.cause || err
            }
          );
        }
        throw AxiosError_default.from(err, err && err.code, config4, request);
      }
    };
  };
  var seedCache = /* @__PURE__ */ new Map();
  var getFetch = (config4) => {
    let env = config4 && config4.env || {};
    const { fetch: fetch2, Request, Response } = env;
    const seeds = [
      Request,
      Response,
      fetch2
    ];
    let len = seeds.length, i = len, seed, target, map = seedCache;
    while (i--) {
      seed = seeds[i];
      target = map.get(seed);
      target === void 0 && map.set(seed, target = i ? /* @__PURE__ */ new Map() : factory(env));
      map = target;
    }
    return target;
  };
  var adapter = getFetch();

  // node_modules/axios/lib/adapters/adapters.js
  var knownAdapters = {
    http: null_default,
    xhr: xhr_default,
    fetch: {
      get: getFetch
    }
  };
  utils_default.forEach(knownAdapters, (fn, value) => {
    if (fn) {
      try {
        Object.defineProperty(fn, "name", { value });
      } catch (e) {
      }
      Object.defineProperty(fn, "adapterName", { value });
    }
  });
  var renderReason = (reason) => `- ${reason}`;
  var isResolvedHandle = (adapter2) => utils_default.isFunction(adapter2) || adapter2 === null || adapter2 === false;
  function getAdapter(adapters, config4) {
    adapters = utils_default.isArray(adapters) ? adapters : [adapters];
    const { length } = adapters;
    let nameOrAdapter;
    let adapter2;
    const rejectedReasons = {};
    for (let i = 0; i < length; i++) {
      nameOrAdapter = adapters[i];
      let id;
      adapter2 = nameOrAdapter;
      if (!isResolvedHandle(nameOrAdapter)) {
        adapter2 = knownAdapters[(id = String(nameOrAdapter)).toLowerCase()];
        if (adapter2 === void 0) {
          throw new AxiosError_default(`Unknown adapter '${id}'`);
        }
      }
      if (adapter2 && (utils_default.isFunction(adapter2) || (adapter2 = adapter2.get(config4)))) {
        break;
      }
      rejectedReasons[id || "#" + i] = adapter2;
    }
    if (!adapter2) {
      const reasons = Object.entries(rejectedReasons).map(
        ([id, state]) => `adapter ${id} ` + (state === false ? "is not supported by the environment" : "is not available in the build")
      );
      let s = length ? reasons.length > 1 ? "since :\n" + reasons.map(renderReason).join("\n") : " " + renderReason(reasons[0]) : "as no adapter specified";
      throw new AxiosError_default(
        `There is no suitable adapter to dispatch the request ` + s,
        "ERR_NOT_SUPPORT"
      );
    }
    return adapter2;
  }
  var adapters_default = {
    /**
     * Resolve an adapter from a list of adapter names or functions.
     * @type {Function}
     */
    getAdapter,
    /**
     * Exposes all known adapters
     * @type {Object<string, Function|Object>}
     */
    adapters: knownAdapters
  };

  // node_modules/axios/lib/core/dispatchRequest.js
  function throwIfCancellationRequested(config4) {
    if (config4.cancelToken) {
      config4.cancelToken.throwIfRequested();
    }
    if (config4.signal && config4.signal.aborted) {
      throw new CanceledError_default(null, config4);
    }
  }
  function dispatchRequest(config4) {
    throwIfCancellationRequested(config4);
    config4.headers = AxiosHeaders_default.from(config4.headers);
    config4.data = transformData.call(
      config4,
      config4.transformRequest
    );
    if (["post", "put", "patch"].indexOf(config4.method) !== -1) {
      config4.headers.setContentType("application/x-www-form-urlencoded", false);
    }
    const adapter2 = adapters_default.getAdapter(config4.adapter || defaults_default.adapter, config4);
    return adapter2(config4).then(function onAdapterResolution(response) {
      throwIfCancellationRequested(config4);
      response.data = transformData.call(
        config4,
        config4.transformResponse,
        response
      );
      response.headers = AxiosHeaders_default.from(response.headers);
      return response;
    }, function onAdapterRejection(reason) {
      if (!isCancel(reason)) {
        throwIfCancellationRequested(config4);
        if (reason && reason.response) {
          reason.response.data = transformData.call(
            config4,
            config4.transformResponse,
            reason.response
          );
          reason.response.headers = AxiosHeaders_default.from(reason.response.headers);
        }
      }
      return Promise.reject(reason);
    });
  }

  // node_modules/axios/lib/env/data.js
  var VERSION = "1.13.2";

  // node_modules/axios/lib/helpers/validator.js
  var validators = {};
  ["object", "boolean", "number", "function", "string", "symbol"].forEach((type, i) => {
    validators[type] = function validator(thing) {
      return typeof thing === type || "a" + (i < 1 ? "n " : " ") + type;
    };
  });
  var deprecatedWarnings = {};
  validators.transitional = function transitional(validator, version, message) {
    function formatMessage(opt, desc) {
      return "[Axios v" + VERSION + "] Transitional option '" + opt + "'" + desc + (message ? ". " + message : "");
    }
    return (value, opt, opts) => {
      if (validator === false) {
        throw new AxiosError_default(
          formatMessage(opt, " has been removed" + (version ? " in " + version : "")),
          AxiosError_default.ERR_DEPRECATED
        );
      }
      if (version && !deprecatedWarnings[opt]) {
        deprecatedWarnings[opt] = true;
        console.warn(
          formatMessage(
            opt,
            " has been deprecated since v" + version + " and will be removed in the near future"
          )
        );
      }
      return validator ? validator(value, opt, opts) : true;
    };
  };
  validators.spelling = function spelling(correctSpelling) {
    return (value, opt) => {
      console.warn(`${opt} is likely a misspelling of ${correctSpelling}`);
      return true;
    };
  };
  function assertOptions(options, schema, allowUnknown) {
    if (typeof options !== "object") {
      throw new AxiosError_default("options must be an object", AxiosError_default.ERR_BAD_OPTION_VALUE);
    }
    const keys2 = Object.keys(options);
    let i = keys2.length;
    while (i-- > 0) {
      const opt = keys2[i];
      const validator = schema[opt];
      if (validator) {
        const value = options[opt];
        const result = value === void 0 || validator(value, opt, options);
        if (result !== true) {
          throw new AxiosError_default("option " + opt + " must be " + result, AxiosError_default.ERR_BAD_OPTION_VALUE);
        }
        continue;
      }
      if (allowUnknown !== true) {
        throw new AxiosError_default("Unknown option " + opt, AxiosError_default.ERR_BAD_OPTION);
      }
    }
  }
  var validator_default = {
    assertOptions,
    validators
  };

  // node_modules/axios/lib/core/Axios.js
  var validators2 = validator_default.validators;
  var Axios = class {
    constructor(instanceConfig) {
      this.defaults = instanceConfig || {};
      this.interceptors = {
        request: new InterceptorManager_default(),
        response: new InterceptorManager_default()
      };
    }
    /**
     * Dispatch a request
     *
     * @param {String|Object} configOrUrl The config specific for this request (merged with this.defaults)
     * @param {?Object} config
     *
     * @returns {Promise} The Promise to be fulfilled
     */
    async request(configOrUrl, config4) {
      try {
        return await this._request(configOrUrl, config4);
      } catch (err) {
        if (err instanceof Error) {
          let dummy = {};
          Error.captureStackTrace ? Error.captureStackTrace(dummy) : dummy = new Error();
          const stack = dummy.stack ? dummy.stack.replace(/^.+\n/, "") : "";
          try {
            if (!err.stack) {
              err.stack = stack;
            } else if (stack && !String(err.stack).endsWith(stack.replace(/^.+\n.+\n/, ""))) {
              err.stack += "\n" + stack;
            }
          } catch (e) {
          }
        }
        throw err;
      }
    }
    _request(configOrUrl, config4) {
      if (typeof configOrUrl === "string") {
        config4 = config4 || {};
        config4.url = configOrUrl;
      } else {
        config4 = configOrUrl || {};
      }
      config4 = mergeConfig(this.defaults, config4);
      const { transitional: transitional2, paramsSerializer, headers } = config4;
      if (transitional2 !== void 0) {
        validator_default.assertOptions(transitional2, {
          silentJSONParsing: validators2.transitional(validators2.boolean),
          forcedJSONParsing: validators2.transitional(validators2.boolean),
          clarifyTimeoutError: validators2.transitional(validators2.boolean)
        }, false);
      }
      if (paramsSerializer != null) {
        if (utils_default.isFunction(paramsSerializer)) {
          config4.paramsSerializer = {
            serialize: paramsSerializer
          };
        } else {
          validator_default.assertOptions(paramsSerializer, {
            encode: validators2.function,
            serialize: validators2.function
          }, true);
        }
      }
      if (config4.allowAbsoluteUrls !== void 0) {
      } else if (this.defaults.allowAbsoluteUrls !== void 0) {
        config4.allowAbsoluteUrls = this.defaults.allowAbsoluteUrls;
      } else {
        config4.allowAbsoluteUrls = true;
      }
      validator_default.assertOptions(config4, {
        baseUrl: validators2.spelling("baseURL"),
        withXsrfToken: validators2.spelling("withXSRFToken")
      }, true);
      config4.method = (config4.method || this.defaults.method || "get").toLowerCase();
      let contextHeaders = headers && utils_default.merge(
        headers.common,
        headers[config4.method]
      );
      headers && utils_default.forEach(
        ["delete", "get", "head", "post", "put", "patch", "common"],
        (method) => {
          delete headers[method];
        }
      );
      config4.headers = AxiosHeaders_default.concat(contextHeaders, headers);
      const requestInterceptorChain = [];
      let synchronousRequestInterceptors = true;
      this.interceptors.request.forEach(function unshiftRequestInterceptors(interceptor2) {
        if (typeof interceptor2.runWhen === "function" && interceptor2.runWhen(config4) === false) {
          return;
        }
        synchronousRequestInterceptors = synchronousRequestInterceptors && interceptor2.synchronous;
        requestInterceptorChain.unshift(interceptor2.fulfilled, interceptor2.rejected);
      });
      const responseInterceptorChain = [];
      this.interceptors.response.forEach(function pushResponseInterceptors(interceptor2) {
        responseInterceptorChain.push(interceptor2.fulfilled, interceptor2.rejected);
      });
      let promise;
      let i = 0;
      let len;
      if (!synchronousRequestInterceptors) {
        const chain = [dispatchRequest.bind(this), void 0];
        chain.unshift(...requestInterceptorChain);
        chain.push(...responseInterceptorChain);
        len = chain.length;
        promise = Promise.resolve(config4);
        while (i < len) {
          promise = promise.then(chain[i++], chain[i++]);
        }
        return promise;
      }
      len = requestInterceptorChain.length;
      let newConfig = config4;
      while (i < len) {
        const onFulfilled = requestInterceptorChain[i++];
        const onRejected = requestInterceptorChain[i++];
        try {
          newConfig = onFulfilled(newConfig);
        } catch (error2) {
          onRejected.call(this, error2);
          break;
        }
      }
      try {
        promise = dispatchRequest.call(this, newConfig);
      } catch (error2) {
        return Promise.reject(error2);
      }
      i = 0;
      len = responseInterceptorChain.length;
      while (i < len) {
        promise = promise.then(responseInterceptorChain[i++], responseInterceptorChain[i++]);
      }
      return promise;
    }
    getUri(config4) {
      config4 = mergeConfig(this.defaults, config4);
      const fullPath = buildFullPath(config4.baseURL, config4.url, config4.allowAbsoluteUrls);
      return buildURL(fullPath, config4.params, config4.paramsSerializer);
    }
  };
  utils_default.forEach(["delete", "get", "head", "options"], function forEachMethodNoData(method) {
    Axios.prototype[method] = function(url, config4) {
      return this.request(mergeConfig(config4 || {}, {
        method,
        url,
        data: (config4 || {}).data
      }));
    };
  });
  utils_default.forEach(["post", "put", "patch"], function forEachMethodWithData(method) {
    function generateHTTPMethod(isForm) {
      return function httpMethod(url, data2, config4) {
        return this.request(mergeConfig(config4 || {}, {
          method,
          headers: isForm ? {
            "Content-Type": "multipart/form-data"
          } : {},
          url,
          data: data2
        }));
      };
    }
    Axios.prototype[method] = generateHTTPMethod();
    Axios.prototype[method + "Form"] = generateHTTPMethod(true);
  });
  var Axios_default = Axios;

  // node_modules/axios/lib/cancel/CancelToken.js
  var CancelToken = class _CancelToken {
    constructor(executor) {
      if (typeof executor !== "function") {
        throw new TypeError("executor must be a function.");
      }
      let resolvePromise;
      this.promise = new Promise(function promiseExecutor(resolve) {
        resolvePromise = resolve;
      });
      const token = this;
      this.promise.then((cancel) => {
        if (!token._listeners) return;
        let i = token._listeners.length;
        while (i-- > 0) {
          token._listeners[i](cancel);
        }
        token._listeners = null;
      });
      this.promise.then = (onfulfilled) => {
        let _resolve;
        const promise = new Promise((resolve) => {
          token.subscribe(resolve);
          _resolve = resolve;
        }).then(onfulfilled);
        promise.cancel = function reject() {
          token.unsubscribe(_resolve);
        };
        return promise;
      };
      executor(function cancel(message, config4, request) {
        if (token.reason) {
          return;
        }
        token.reason = new CanceledError_default(message, config4, request);
        resolvePromise(token.reason);
      });
    }
    /**
     * Throws a `CanceledError` if cancellation has been requested.
     */
    throwIfRequested() {
      if (this.reason) {
        throw this.reason;
      }
    }
    /**
     * Subscribe to the cancel signal
     */
    subscribe(listener) {
      if (this.reason) {
        listener(this.reason);
        return;
      }
      if (this._listeners) {
        this._listeners.push(listener);
      } else {
        this._listeners = [listener];
      }
    }
    /**
     * Unsubscribe from the cancel signal
     */
    unsubscribe(listener) {
      if (!this._listeners) {
        return;
      }
      const index = this._listeners.indexOf(listener);
      if (index !== -1) {
        this._listeners.splice(index, 1);
      }
    }
    toAbortSignal() {
      const controller = new AbortController();
      const abort = (err) => {
        controller.abort(err);
      };
      this.subscribe(abort);
      controller.signal.unsubscribe = () => this.unsubscribe(abort);
      return controller.signal;
    }
    /**
     * Returns an object that contains a new `CancelToken` and a function that, when called,
     * cancels the `CancelToken`.
     */
    static source() {
      let cancel;
      const token = new _CancelToken(function executor(c) {
        cancel = c;
      });
      return {
        token,
        cancel
      };
    }
  };
  var CancelToken_default = CancelToken;

  // node_modules/axios/lib/helpers/spread.js
  function spread(callback) {
    return function wrap(arr) {
      return callback.apply(null, arr);
    };
  }

  // node_modules/axios/lib/helpers/isAxiosError.js
  function isAxiosError(payload) {
    return utils_default.isObject(payload) && payload.isAxiosError === true;
  }

  // node_modules/axios/lib/helpers/HttpStatusCode.js
  var HttpStatusCode = {
    Continue: 100,
    SwitchingProtocols: 101,
    Processing: 102,
    EarlyHints: 103,
    Ok: 200,
    Created: 201,
    Accepted: 202,
    NonAuthoritativeInformation: 203,
    NoContent: 204,
    ResetContent: 205,
    PartialContent: 206,
    MultiStatus: 207,
    AlreadyReported: 208,
    ImUsed: 226,
    MultipleChoices: 300,
    MovedPermanently: 301,
    Found: 302,
    SeeOther: 303,
    NotModified: 304,
    UseProxy: 305,
    Unused: 306,
    TemporaryRedirect: 307,
    PermanentRedirect: 308,
    BadRequest: 400,
    Unauthorized: 401,
    PaymentRequired: 402,
    Forbidden: 403,
    NotFound: 404,
    MethodNotAllowed: 405,
    NotAcceptable: 406,
    ProxyAuthenticationRequired: 407,
    RequestTimeout: 408,
    Conflict: 409,
    Gone: 410,
    LengthRequired: 411,
    PreconditionFailed: 412,
    PayloadTooLarge: 413,
    UriTooLong: 414,
    UnsupportedMediaType: 415,
    RangeNotSatisfiable: 416,
    ExpectationFailed: 417,
    ImATeapot: 418,
    MisdirectedRequest: 421,
    UnprocessableEntity: 422,
    Locked: 423,
    FailedDependency: 424,
    TooEarly: 425,
    UpgradeRequired: 426,
    PreconditionRequired: 428,
    TooManyRequests: 429,
    RequestHeaderFieldsTooLarge: 431,
    UnavailableForLegalReasons: 451,
    InternalServerError: 500,
    NotImplemented: 501,
    BadGateway: 502,
    ServiceUnavailable: 503,
    GatewayTimeout: 504,
    HttpVersionNotSupported: 505,
    VariantAlsoNegotiates: 506,
    InsufficientStorage: 507,
    LoopDetected: 508,
    NotExtended: 510,
    NetworkAuthenticationRequired: 511,
    WebServerIsDown: 521,
    ConnectionTimedOut: 522,
    OriginIsUnreachable: 523,
    TimeoutOccurred: 524,
    SslHandshakeFailed: 525,
    InvalidSslCertificate: 526
  };
  Object.entries(HttpStatusCode).forEach(([key, value]) => {
    HttpStatusCode[value] = key;
  });
  var HttpStatusCode_default = HttpStatusCode;

  // node_modules/axios/lib/axios.js
  function createInstance(defaultConfig) {
    const context = new Axios_default(defaultConfig);
    const instance = bind(Axios_default.prototype.request, context);
    utils_default.extend(instance, Axios_default.prototype, context, { allOwnKeys: true });
    utils_default.extend(instance, context, null, { allOwnKeys: true });
    instance.create = function create(instanceConfig) {
      return createInstance(mergeConfig(defaultConfig, instanceConfig));
    };
    return instance;
  }
  var axios = createInstance(defaults_default);
  axios.Axios = Axios_default;
  axios.CanceledError = CanceledError_default;
  axios.CancelToken = CancelToken_default;
  axios.isCancel = isCancel;
  axios.VERSION = VERSION;
  axios.toFormData = toFormData_default;
  axios.AxiosError = AxiosError_default;
  axios.Cancel = axios.CanceledError;
  axios.all = function all(promises) {
    return Promise.all(promises);
  };
  axios.spread = spread;
  axios.isAxiosError = isAxiosError;
  axios.mergeConfig = mergeConfig;
  axios.AxiosHeaders = AxiosHeaders_default;
  axios.formToJSON = (thing) => formDataToJSON_default(utils_default.isHTMLForm(thing) ? new FormData(thing) : thing);
  axios.getAdapter = adapters_default.getAdapter;
  axios.HttpStatusCode = HttpStatusCode_default;
  axios.default = axios;
  var axios_default = axios;

  // node_modules/axios/index.js
  var {
    Axios: Axios2,
    AxiosError: AxiosError2,
    CanceledError: CanceledError2,
    isCancel: isCancel2,
    CancelToken: CancelToken2,
    VERSION: VERSION2,
    all: all2,
    Cancel,
    isAxiosError: isAxiosError2,
    spread: spread2,
    toFormData: toFormData2,
    AxiosHeaders: AxiosHeaders2,
    HttpStatusCode: HttpStatusCode2,
    formToJSON,
    getAdapter: getAdapter2,
    mergeConfig: mergeConfig2
  } = axios_default;

  // resources/js/bootstrap.js
  window.axios = axios_default;
  window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

  // node_modules/alpinejs/dist/module.esm.js
  var flushPending = false;
  var flushing = false;
  var queue = [];
  var lastFlushedIndex = -1;
  function scheduler(callback) {
    queueJob(callback);
  }
  function queueJob(job) {
    if (!queue.includes(job))
      queue.push(job);
    queueFlush();
  }
  function dequeueJob(job) {
    let index = queue.indexOf(job);
    if (index !== -1 && index > lastFlushedIndex)
      queue.splice(index, 1);
  }
  function queueFlush() {
    if (!flushing && !flushPending) {
      flushPending = true;
      queueMicrotask(flushJobs);
    }
  }
  function flushJobs() {
    flushPending = false;
    flushing = true;
    for (let i = 0; i < queue.length; i++) {
      queue[i]();
      lastFlushedIndex = i;
    }
    queue.length = 0;
    lastFlushedIndex = -1;
    flushing = false;
  }
  var reactive;
  var effect;
  var release;
  var raw;
  var shouldSchedule = true;
  function disableEffectScheduling(callback) {
    shouldSchedule = false;
    callback();
    shouldSchedule = true;
  }
  function setReactivityEngine(engine) {
    reactive = engine.reactive;
    release = engine.release;
    effect = (callback) => engine.effect(callback, { scheduler: (task) => {
      if (shouldSchedule) {
        scheduler(task);
      } else {
        task();
      }
    } });
    raw = engine.raw;
  }
  function overrideEffect(override) {
    effect = override;
  }
  function elementBoundEffect(el) {
    let cleanup2 = () => {
    };
    let wrappedEffect = (callback) => {
      let effectReference = effect(callback);
      if (!el._x_effects) {
        el._x_effects = /* @__PURE__ */ new Set();
        el._x_runEffects = () => {
          el._x_effects.forEach((i) => i());
        };
      }
      el._x_effects.add(effectReference);
      cleanup2 = () => {
        if (effectReference === void 0)
          return;
        el._x_effects.delete(effectReference);
        release(effectReference);
      };
      return effectReference;
    };
    return [wrappedEffect, () => {
      cleanup2();
    }];
  }
  function watch(getter, callback) {
    let firstTime = true;
    let oldValue;
    let effectReference = effect(() => {
      let value = getter();
      JSON.stringify(value);
      if (!firstTime) {
        queueMicrotask(() => {
          callback(value, oldValue);
          oldValue = value;
        });
      } else {
        oldValue = value;
      }
      firstTime = false;
    });
    return () => release(effectReference);
  }
  var onAttributeAddeds = [];
  var onElRemoveds = [];
  var onElAddeds = [];
  function onElAdded(callback) {
    onElAddeds.push(callback);
  }
  function onElRemoved(el, callback) {
    if (typeof callback === "function") {
      if (!el._x_cleanups)
        el._x_cleanups = [];
      el._x_cleanups.push(callback);
    } else {
      callback = el;
      onElRemoveds.push(callback);
    }
  }
  function onAttributesAdded(callback) {
    onAttributeAddeds.push(callback);
  }
  function onAttributeRemoved(el, name, callback) {
    if (!el._x_attributeCleanups)
      el._x_attributeCleanups = {};
    if (!el._x_attributeCleanups[name])
      el._x_attributeCleanups[name] = [];
    el._x_attributeCleanups[name].push(callback);
  }
  function cleanupAttributes(el, names) {
    if (!el._x_attributeCleanups)
      return;
    Object.entries(el._x_attributeCleanups).forEach(([name, value]) => {
      if (names === void 0 || names.includes(name)) {
        value.forEach((i) => i());
        delete el._x_attributeCleanups[name];
      }
    });
  }
  function cleanupElement(el) {
    el._x_effects?.forEach(dequeueJob);
    while (el._x_cleanups?.length)
      el._x_cleanups.pop()();
  }
  var observer = new MutationObserver(onMutate);
  var currentlyObserving = false;
  function startObservingMutations() {
    observer.observe(document, { subtree: true, childList: true, attributes: true, attributeOldValue: true });
    currentlyObserving = true;
  }
  function stopObservingMutations() {
    flushObserver();
    observer.disconnect();
    currentlyObserving = false;
  }
  var queuedMutations = [];
  function flushObserver() {
    let records = observer.takeRecords();
    queuedMutations.push(() => records.length > 0 && onMutate(records));
    let queueLengthWhenTriggered = queuedMutations.length;
    queueMicrotask(() => {
      if (queuedMutations.length === queueLengthWhenTriggered) {
        while (queuedMutations.length > 0)
          queuedMutations.shift()();
      }
    });
  }
  function mutateDom(callback) {
    if (!currentlyObserving)
      return callback();
    stopObservingMutations();
    let result = callback();
    startObservingMutations();
    return result;
  }
  var isCollecting = false;
  var deferredMutations = [];
  function deferMutations() {
    isCollecting = true;
  }
  function flushAndStopDeferringMutations() {
    isCollecting = false;
    onMutate(deferredMutations);
    deferredMutations = [];
  }
  function onMutate(mutations) {
    if (isCollecting) {
      deferredMutations = deferredMutations.concat(mutations);
      return;
    }
    let addedNodes = [];
    let removedNodes = /* @__PURE__ */ new Set();
    let addedAttributes = /* @__PURE__ */ new Map();
    let removedAttributes = /* @__PURE__ */ new Map();
    for (let i = 0; i < mutations.length; i++) {
      if (mutations[i].target._x_ignoreMutationObserver)
        continue;
      if (mutations[i].type === "childList") {
        mutations[i].removedNodes.forEach((node) => {
          if (node.nodeType !== 1)
            return;
          if (!node._x_marker)
            return;
          removedNodes.add(node);
        });
        mutations[i].addedNodes.forEach((node) => {
          if (node.nodeType !== 1)
            return;
          if (removedNodes.has(node)) {
            removedNodes.delete(node);
            return;
          }
          if (node._x_marker)
            return;
          addedNodes.push(node);
        });
      }
      if (mutations[i].type === "attributes") {
        let el = mutations[i].target;
        let name = mutations[i].attributeName;
        let oldValue = mutations[i].oldValue;
        let add2 = () => {
          if (!addedAttributes.has(el))
            addedAttributes.set(el, []);
          addedAttributes.get(el).push({ name, value: el.getAttribute(name) });
        };
        let remove = () => {
          if (!removedAttributes.has(el))
            removedAttributes.set(el, []);
          removedAttributes.get(el).push(name);
        };
        if (el.hasAttribute(name) && oldValue === null) {
          add2();
        } else if (el.hasAttribute(name)) {
          remove();
          add2();
        } else {
          remove();
        }
      }
    }
    removedAttributes.forEach((attrs, el) => {
      cleanupAttributes(el, attrs);
    });
    addedAttributes.forEach((attrs, el) => {
      onAttributeAddeds.forEach((i) => i(el, attrs));
    });
    for (let node of removedNodes) {
      if (addedNodes.some((i) => i.contains(node)))
        continue;
      onElRemoveds.forEach((i) => i(node));
    }
    for (let node of addedNodes) {
      if (!node.isConnected)
        continue;
      onElAddeds.forEach((i) => i(node));
    }
    addedNodes = null;
    removedNodes = null;
    addedAttributes = null;
    removedAttributes = null;
  }
  function scope(node) {
    return mergeProxies(closestDataStack(node));
  }
  function addScopeToNode(node, data2, referenceNode) {
    node._x_dataStack = [data2, ...closestDataStack(referenceNode || node)];
    return () => {
      node._x_dataStack = node._x_dataStack.filter((i) => i !== data2);
    };
  }
  function closestDataStack(node) {
    if (node._x_dataStack)
      return node._x_dataStack;
    if (typeof ShadowRoot === "function" && node instanceof ShadowRoot) {
      return closestDataStack(node.host);
    }
    if (!node.parentNode) {
      return [];
    }
    return closestDataStack(node.parentNode);
  }
  function mergeProxies(objects) {
    return new Proxy({ objects }, mergeProxyTrap);
  }
  var mergeProxyTrap = {
    ownKeys({ objects }) {
      return Array.from(
        new Set(objects.flatMap((i) => Object.keys(i)))
      );
    },
    has({ objects }, name) {
      if (name == Symbol.unscopables)
        return false;
      return objects.some(
        (obj) => Object.prototype.hasOwnProperty.call(obj, name) || Reflect.has(obj, name)
      );
    },
    get({ objects }, name, thisProxy) {
      if (name == "toJSON")
        return collapseProxies;
      return Reflect.get(
        objects.find(
          (obj) => Reflect.has(obj, name)
        ) || {},
        name,
        thisProxy
      );
    },
    set({ objects }, name, value, thisProxy) {
      const target = objects.find(
        (obj) => Object.prototype.hasOwnProperty.call(obj, name)
      ) || objects[objects.length - 1];
      const descriptor = Object.getOwnPropertyDescriptor(target, name);
      if (descriptor?.set && descriptor?.get)
        return descriptor.set.call(thisProxy, value) || true;
      return Reflect.set(target, name, value);
    }
  };
  function collapseProxies() {
    let keys2 = Reflect.ownKeys(this);
    return keys2.reduce((acc, key) => {
      acc[key] = Reflect.get(this, key);
      return acc;
    }, {});
  }
  function initInterceptors(data2) {
    let isObject22 = (val) => typeof val === "object" && !Array.isArray(val) && val !== null;
    let recurse = (obj, basePath = "") => {
      Object.entries(Object.getOwnPropertyDescriptors(obj)).forEach(([key, { value, enumerable }]) => {
        if (enumerable === false || value === void 0)
          return;
        if (typeof value === "object" && value !== null && value.__v_skip)
          return;
        let path = basePath === "" ? key : `${basePath}.${key}`;
        if (typeof value === "object" && value !== null && value._x_interceptor) {
          obj[key] = value.initialize(data2, path, key);
        } else {
          if (isObject22(value) && value !== obj && !(value instanceof Element)) {
            recurse(value, path);
          }
        }
      });
    };
    return recurse(data2);
  }
  function interceptor(callback, mutateObj = () => {
  }) {
    let obj = {
      initialValue: void 0,
      _x_interceptor: true,
      initialize(data2, path, key) {
        return callback(this.initialValue, () => get(data2, path), (value) => set(data2, path, value), path, key);
      }
    };
    mutateObj(obj);
    return (initialValue) => {
      if (typeof initialValue === "object" && initialValue !== null && initialValue._x_interceptor) {
        let initialize = obj.initialize.bind(obj);
        obj.initialize = (data2, path, key) => {
          let innerValue = initialValue.initialize(data2, path, key);
          obj.initialValue = innerValue;
          return initialize(data2, path, key);
        };
      } else {
        obj.initialValue = initialValue;
      }
      return obj;
    };
  }
  function get(obj, path) {
    return path.split(".").reduce((carry, segment) => carry[segment], obj);
  }
  function set(obj, path, value) {
    if (typeof path === "string")
      path = path.split(".");
    if (path.length === 1)
      obj[path[0]] = value;
    else if (path.length === 0)
      throw error;
    else {
      if (obj[path[0]])
        return set(obj[path[0]], path.slice(1), value);
      else {
        obj[path[0]] = {};
        return set(obj[path[0]], path.slice(1), value);
      }
    }
  }
  var magics = {};
  function magic(name, callback) {
    magics[name] = callback;
  }
  function injectMagics(obj, el) {
    let memoizedUtilities = getUtilities(el);
    Object.entries(magics).forEach(([name, callback]) => {
      Object.defineProperty(obj, `$${name}`, {
        get() {
          return callback(el, memoizedUtilities);
        },
        enumerable: false
      });
    });
    return obj;
  }
  function getUtilities(el) {
    let [utilities, cleanup2] = getElementBoundUtilities(el);
    let utils = { interceptor, ...utilities };
    onElRemoved(el, cleanup2);
    return utils;
  }
  function tryCatch(el, expression, callback, ...args) {
    try {
      return callback(...args);
    } catch (e) {
      handleError(e, el, expression);
    }
  }
  function handleError(...args) {
    return errorHandler(...args);
  }
  var errorHandler = normalErrorHandler;
  function setErrorHandler(handler4) {
    errorHandler = handler4;
  }
  function normalErrorHandler(error2, el, expression = void 0) {
    error2 = Object.assign(
      error2 ?? { message: "No error message given." },
      { el, expression }
    );
    console.warn(`Alpine Expression Error: ${error2.message}

${expression ? 'Expression: "' + expression + '"\n\n' : ""}`, el);
    setTimeout(() => {
      throw error2;
    }, 0);
  }
  var shouldAutoEvaluateFunctions = true;
  function dontAutoEvaluateFunctions(callback) {
    let cache = shouldAutoEvaluateFunctions;
    shouldAutoEvaluateFunctions = false;
    let result = callback();
    shouldAutoEvaluateFunctions = cache;
    return result;
  }
  function evaluate(el, expression, extras = {}) {
    let result;
    evaluateLater(el, expression)((value) => result = value, extras);
    return result;
  }
  function evaluateLater(...args) {
    return theEvaluatorFunction(...args);
  }
  var theEvaluatorFunction = normalEvaluator;
  function setEvaluator(newEvaluator) {
    theEvaluatorFunction = newEvaluator;
  }
  function normalEvaluator(el, expression) {
    let overriddenMagics = {};
    injectMagics(overriddenMagics, el);
    let dataStack = [overriddenMagics, ...closestDataStack(el)];
    let evaluator = typeof expression === "function" ? generateEvaluatorFromFunction(dataStack, expression) : generateEvaluatorFromString(dataStack, expression, el);
    return tryCatch.bind(null, el, expression, evaluator);
  }
  function generateEvaluatorFromFunction(dataStack, func) {
    return (receiver = () => {
    }, { scope: scope2 = {}, params = [], context } = {}) => {
      let result = func.apply(mergeProxies([scope2, ...dataStack]), params);
      runIfTypeOfFunction(receiver, result);
    };
  }
  var evaluatorMemo = {};
  function generateFunctionFromString(expression, el) {
    if (evaluatorMemo[expression]) {
      return evaluatorMemo[expression];
    }
    let AsyncFunction = Object.getPrototypeOf(async function() {
    }).constructor;
    let rightSideSafeExpression = /^[\n\s]*if.*\(.*\)/.test(expression.trim()) || /^(let|const)\s/.test(expression.trim()) ? `(async()=>{ ${expression} })()` : expression;
    const safeAsyncFunction = () => {
      try {
        let func2 = new AsyncFunction(
          ["__self", "scope"],
          `with (scope) { __self.result = ${rightSideSafeExpression} }; __self.finished = true; return __self.result;`
        );
        Object.defineProperty(func2, "name", {
          value: `[Alpine] ${expression}`
        });
        return func2;
      } catch (error2) {
        handleError(error2, el, expression);
        return Promise.resolve();
      }
    };
    let func = safeAsyncFunction();
    evaluatorMemo[expression] = func;
    return func;
  }
  function generateEvaluatorFromString(dataStack, expression, el) {
    let func = generateFunctionFromString(expression, el);
    return (receiver = () => {
    }, { scope: scope2 = {}, params = [], context } = {}) => {
      func.result = void 0;
      func.finished = false;
      let completeScope = mergeProxies([scope2, ...dataStack]);
      if (typeof func === "function") {
        let promise = func.call(context, func, completeScope).catch((error2) => handleError(error2, el, expression));
        if (func.finished) {
          runIfTypeOfFunction(receiver, func.result, completeScope, params, el);
          func.result = void 0;
        } else {
          promise.then((result) => {
            runIfTypeOfFunction(receiver, result, completeScope, params, el);
          }).catch((error2) => handleError(error2, el, expression)).finally(() => func.result = void 0);
        }
      }
    };
  }
  function runIfTypeOfFunction(receiver, value, scope2, params, el) {
    if (shouldAutoEvaluateFunctions && typeof value === "function") {
      let result = value.apply(scope2, params);
      if (result instanceof Promise) {
        result.then((i) => runIfTypeOfFunction(receiver, i, scope2, params)).catch((error2) => handleError(error2, el, value));
      } else {
        receiver(result);
      }
    } else if (typeof value === "object" && value instanceof Promise) {
      value.then((i) => receiver(i));
    } else {
      receiver(value);
    }
  }
  var prefixAsString = "x-";
  function prefix(subject = "") {
    return prefixAsString + subject;
  }
  function setPrefix(newPrefix) {
    prefixAsString = newPrefix;
  }
  var directiveHandlers = {};
  function directive(name, callback) {
    directiveHandlers[name] = callback;
    return {
      before(directive2) {
        if (!directiveHandlers[directive2]) {
          console.warn(String.raw`Cannot find directive \`${directive2}\`. \`${name}\` will use the default order of execution`);
          return;
        }
        const pos = directiveOrder.indexOf(directive2);
        directiveOrder.splice(pos >= 0 ? pos : directiveOrder.indexOf("DEFAULT"), 0, name);
      }
    };
  }
  function directiveExists(name) {
    return Object.keys(directiveHandlers).includes(name);
  }
  function directives(el, attributes, originalAttributeOverride) {
    attributes = Array.from(attributes);
    if (el._x_virtualDirectives) {
      let vAttributes = Object.entries(el._x_virtualDirectives).map(([name, value]) => ({ name, value }));
      let staticAttributes = attributesOnly(vAttributes);
      vAttributes = vAttributes.map((attribute) => {
        if (staticAttributes.find((attr) => attr.name === attribute.name)) {
          return {
            name: `x-bind:${attribute.name}`,
            value: `"${attribute.value}"`
          };
        }
        return attribute;
      });
      attributes = attributes.concat(vAttributes);
    }
    let transformedAttributeMap = {};
    let directives2 = attributes.map(toTransformedAttributes((newName, oldName) => transformedAttributeMap[newName] = oldName)).filter(outNonAlpineAttributes).map(toParsedDirectives(transformedAttributeMap, originalAttributeOverride)).sort(byPriority);
    return directives2.map((directive2) => {
      return getDirectiveHandler(el, directive2);
    });
  }
  function attributesOnly(attributes) {
    return Array.from(attributes).map(toTransformedAttributes()).filter((attr) => !outNonAlpineAttributes(attr));
  }
  var isDeferringHandlers = false;
  var directiveHandlerStacks = /* @__PURE__ */ new Map();
  var currentHandlerStackKey = Symbol();
  function deferHandlingDirectives(callback) {
    isDeferringHandlers = true;
    let key = Symbol();
    currentHandlerStackKey = key;
    directiveHandlerStacks.set(key, []);
    let flushHandlers = () => {
      while (directiveHandlerStacks.get(key).length)
        directiveHandlerStacks.get(key).shift()();
      directiveHandlerStacks.delete(key);
    };
    let stopDeferring = () => {
      isDeferringHandlers = false;
      flushHandlers();
    };
    callback(flushHandlers);
    stopDeferring();
  }
  function getElementBoundUtilities(el) {
    let cleanups = [];
    let cleanup2 = (callback) => cleanups.push(callback);
    let [effect3, cleanupEffect] = elementBoundEffect(el);
    cleanups.push(cleanupEffect);
    let utilities = {
      Alpine: alpine_default,
      effect: effect3,
      cleanup: cleanup2,
      evaluateLater: evaluateLater.bind(evaluateLater, el),
      evaluate: evaluate.bind(evaluate, el)
    };
    let doCleanup = () => cleanups.forEach((i) => i());
    return [utilities, doCleanup];
  }
  function getDirectiveHandler(el, directive2) {
    let noop2 = () => {
    };
    let handler4 = directiveHandlers[directive2.type] || noop2;
    let [utilities, cleanup2] = getElementBoundUtilities(el);
    onAttributeRemoved(el, directive2.original, cleanup2);
    let fullHandler = () => {
      if (el._x_ignore || el._x_ignoreSelf)
        return;
      handler4.inline && handler4.inline(el, directive2, utilities);
      handler4 = handler4.bind(handler4, el, directive2, utilities);
      isDeferringHandlers ? directiveHandlerStacks.get(currentHandlerStackKey).push(handler4) : handler4();
    };
    fullHandler.runCleanups = cleanup2;
    return fullHandler;
  }
  var startingWith = (subject, replacement) => ({ name, value }) => {
    if (name.startsWith(subject))
      name = name.replace(subject, replacement);
    return { name, value };
  };
  var into = (i) => i;
  function toTransformedAttributes(callback = () => {
  }) {
    return ({ name, value }) => {
      let { name: newName, value: newValue } = attributeTransformers.reduce((carry, transform) => {
        return transform(carry);
      }, { name, value });
      if (newName !== name)
        callback(newName, name);
      return { name: newName, value: newValue };
    };
  }
  var attributeTransformers = [];
  function mapAttributes(callback) {
    attributeTransformers.push(callback);
  }
  function outNonAlpineAttributes({ name }) {
    return alpineAttributeRegex().test(name);
  }
  var alpineAttributeRegex = () => new RegExp(`^${prefixAsString}([^:^.]+)\\b`);
  function toParsedDirectives(transformedAttributeMap, originalAttributeOverride) {
    return ({ name, value }) => {
      let typeMatch = name.match(alpineAttributeRegex());
      let valueMatch = name.match(/:([a-zA-Z0-9\-_:]+)/);
      let modifiers = name.match(/\.[^.\]]+(?=[^\]]*$)/g) || [];
      let original = originalAttributeOverride || transformedAttributeMap[name] || name;
      return {
        type: typeMatch ? typeMatch[1] : null,
        value: valueMatch ? valueMatch[1] : null,
        modifiers: modifiers.map((i) => i.replace(".", "")),
        expression: value,
        original
      };
    };
  }
  var DEFAULT = "DEFAULT";
  var directiveOrder = [
    "ignore",
    "ref",
    "data",
    "id",
    "anchor",
    "bind",
    "init",
    "for",
    "model",
    "modelable",
    "transition",
    "show",
    "if",
    DEFAULT,
    "teleport"
  ];
  function byPriority(a, b) {
    let typeA = directiveOrder.indexOf(a.type) === -1 ? DEFAULT : a.type;
    let typeB = directiveOrder.indexOf(b.type) === -1 ? DEFAULT : b.type;
    return directiveOrder.indexOf(typeA) - directiveOrder.indexOf(typeB);
  }
  function dispatch(el, name, detail = {}) {
    el.dispatchEvent(
      new CustomEvent(name, {
        detail,
        bubbles: true,
        // Allows events to pass the shadow DOM barrier.
        composed: true,
        cancelable: true
      })
    );
  }
  function walk(el, callback) {
    if (typeof ShadowRoot === "function" && el instanceof ShadowRoot) {
      Array.from(el.children).forEach((el2) => walk(el2, callback));
      return;
    }
    let skip = false;
    callback(el, () => skip = true);
    if (skip)
      return;
    let node = el.firstElementChild;
    while (node) {
      walk(node, callback, false);
      node = node.nextElementSibling;
    }
  }
  function warn(message, ...args) {
    console.warn(`Alpine Warning: ${message}`, ...args);
  }
  var started = false;
  function start() {
    if (started)
      warn("Alpine has already been initialized on this page. Calling Alpine.start() more than once can cause problems.");
    started = true;
    if (!document.body)
      warn("Unable to initialize. Trying to load Alpine before `<body>` is available. Did you forget to add `defer` in Alpine's `<script>` tag?");
    dispatch(document, "alpine:init");
    dispatch(document, "alpine:initializing");
    startObservingMutations();
    onElAdded((el) => initTree(el, walk));
    onElRemoved((el) => destroyTree(el));
    onAttributesAdded((el, attrs) => {
      directives(el, attrs).forEach((handle) => handle());
    });
    let outNestedComponents = (el) => !closestRoot(el.parentElement, true);
    Array.from(document.querySelectorAll(allSelectors().join(","))).filter(outNestedComponents).forEach((el) => {
      initTree(el);
    });
    dispatch(document, "alpine:initialized");
    setTimeout(() => {
      warnAboutMissingPlugins();
    });
  }
  var rootSelectorCallbacks = [];
  var initSelectorCallbacks = [];
  function rootSelectors() {
    return rootSelectorCallbacks.map((fn) => fn());
  }
  function allSelectors() {
    return rootSelectorCallbacks.concat(initSelectorCallbacks).map((fn) => fn());
  }
  function addRootSelector(selectorCallback) {
    rootSelectorCallbacks.push(selectorCallback);
  }
  function addInitSelector(selectorCallback) {
    initSelectorCallbacks.push(selectorCallback);
  }
  function closestRoot(el, includeInitSelectors = false) {
    return findClosest(el, (element) => {
      const selectors = includeInitSelectors ? allSelectors() : rootSelectors();
      if (selectors.some((selector) => element.matches(selector)))
        return true;
    });
  }
  function findClosest(el, callback) {
    if (!el)
      return;
    if (callback(el))
      return el;
    if (el._x_teleportBack)
      el = el._x_teleportBack;
    if (!el.parentElement)
      return;
    return findClosest(el.parentElement, callback);
  }
  function isRoot(el) {
    return rootSelectors().some((selector) => el.matches(selector));
  }
  var initInterceptors2 = [];
  function interceptInit(callback) {
    initInterceptors2.push(callback);
  }
  var markerDispenser = 1;
  function initTree(el, walker = walk, intercept = () => {
  }) {
    if (findClosest(el, (i) => i._x_ignore))
      return;
    deferHandlingDirectives(() => {
      walker(el, (el2, skip) => {
        if (el2._x_marker)
          return;
        intercept(el2, skip);
        initInterceptors2.forEach((i) => i(el2, skip));
        directives(el2, el2.attributes).forEach((handle) => handle());
        if (!el2._x_ignore)
          el2._x_marker = markerDispenser++;
        el2._x_ignore && skip();
      });
    });
  }
  function destroyTree(root2, walker = walk) {
    walker(root2, (el) => {
      cleanupElement(el);
      cleanupAttributes(el);
      delete el._x_marker;
    });
  }
  function warnAboutMissingPlugins() {
    let pluginDirectives = [
      ["ui", "dialog", ["[x-dialog], [x-popover]"]],
      ["anchor", "anchor", ["[x-anchor]"]],
      ["sort", "sort", ["[x-sort]"]]
    ];
    pluginDirectives.forEach(([plugin2, directive2, selectors]) => {
      if (directiveExists(directive2))
        return;
      selectors.some((selector) => {
        if (document.querySelector(selector)) {
          warn(`found "${selector}", but missing ${plugin2} plugin`);
          return true;
        }
      });
    });
  }
  var tickStack = [];
  var isHolding = false;
  function nextTick(callback = () => {
  }) {
    queueMicrotask(() => {
      isHolding || setTimeout(() => {
        releaseNextTicks();
      });
    });
    return new Promise((res) => {
      tickStack.push(() => {
        callback();
        res();
      });
    });
  }
  function releaseNextTicks() {
    isHolding = false;
    while (tickStack.length)
      tickStack.shift()();
  }
  function holdNextTicks() {
    isHolding = true;
  }
  function setClasses(el, value) {
    if (Array.isArray(value)) {
      return setClassesFromString(el, value.join(" "));
    } else if (typeof value === "object" && value !== null) {
      return setClassesFromObject(el, value);
    } else if (typeof value === "function") {
      return setClasses(el, value());
    }
    return setClassesFromString(el, value);
  }
  function setClassesFromString(el, classString) {
    let split = (classString2) => classString2.split(" ").filter(Boolean);
    let missingClasses = (classString2) => classString2.split(" ").filter((i) => !el.classList.contains(i)).filter(Boolean);
    let addClassesAndReturnUndo = (classes) => {
      el.classList.add(...classes);
      return () => {
        el.classList.remove(...classes);
      };
    };
    classString = classString === true ? classString = "" : classString || "";
    return addClassesAndReturnUndo(missingClasses(classString));
  }
  function setClassesFromObject(el, classObject) {
    let split = (classString) => classString.split(" ").filter(Boolean);
    let forAdd = Object.entries(classObject).flatMap(([classString, bool]) => bool ? split(classString) : false).filter(Boolean);
    let forRemove = Object.entries(classObject).flatMap(([classString, bool]) => !bool ? split(classString) : false).filter(Boolean);
    let added = [];
    let removed = [];
    forRemove.forEach((i) => {
      if (el.classList.contains(i)) {
        el.classList.remove(i);
        removed.push(i);
      }
    });
    forAdd.forEach((i) => {
      if (!el.classList.contains(i)) {
        el.classList.add(i);
        added.push(i);
      }
    });
    return () => {
      removed.forEach((i) => el.classList.add(i));
      added.forEach((i) => el.classList.remove(i));
    };
  }
  function setStyles(el, value) {
    if (typeof value === "object" && value !== null) {
      return setStylesFromObject(el, value);
    }
    return setStylesFromString(el, value);
  }
  function setStylesFromObject(el, value) {
    let previousStyles = {};
    Object.entries(value).forEach(([key, value2]) => {
      previousStyles[key] = el.style[key];
      if (!key.startsWith("--")) {
        key = kebabCase(key);
      }
      el.style.setProperty(key, value2);
    });
    setTimeout(() => {
      if (el.style.length === 0) {
        el.removeAttribute("style");
      }
    });
    return () => {
      setStyles(el, previousStyles);
    };
  }
  function setStylesFromString(el, value) {
    let cache = el.getAttribute("style", value);
    el.setAttribute("style", value);
    return () => {
      el.setAttribute("style", cache || "");
    };
  }
  function kebabCase(subject) {
    return subject.replace(/([a-z])([A-Z])/g, "$1-$2").toLowerCase();
  }
  function once(callback, fallback = () => {
  }) {
    let called = false;
    return function() {
      if (!called) {
        called = true;
        callback.apply(this, arguments);
      } else {
        fallback.apply(this, arguments);
      }
    };
  }
  directive("transition", (el, { value, modifiers, expression }, { evaluate: evaluate2 }) => {
    if (typeof expression === "function")
      expression = evaluate2(expression);
    if (expression === false)
      return;
    if (!expression || typeof expression === "boolean") {
      registerTransitionsFromHelper(el, modifiers, value);
    } else {
      registerTransitionsFromClassString(el, expression, value);
    }
  });
  function registerTransitionsFromClassString(el, classString, stage) {
    registerTransitionObject(el, setClasses, "");
    let directiveStorageMap = {
      "enter": (classes) => {
        el._x_transition.enter.during = classes;
      },
      "enter-start": (classes) => {
        el._x_transition.enter.start = classes;
      },
      "enter-end": (classes) => {
        el._x_transition.enter.end = classes;
      },
      "leave": (classes) => {
        el._x_transition.leave.during = classes;
      },
      "leave-start": (classes) => {
        el._x_transition.leave.start = classes;
      },
      "leave-end": (classes) => {
        el._x_transition.leave.end = classes;
      }
    };
    directiveStorageMap[stage](classString);
  }
  function registerTransitionsFromHelper(el, modifiers, stage) {
    registerTransitionObject(el, setStyles);
    let doesntSpecify = !modifiers.includes("in") && !modifiers.includes("out") && !stage;
    let transitioningIn = doesntSpecify || modifiers.includes("in") || ["enter"].includes(stage);
    let transitioningOut = doesntSpecify || modifiers.includes("out") || ["leave"].includes(stage);
    if (modifiers.includes("in") && !doesntSpecify) {
      modifiers = modifiers.filter((i, index) => index < modifiers.indexOf("out"));
    }
    if (modifiers.includes("out") && !doesntSpecify) {
      modifiers = modifiers.filter((i, index) => index > modifiers.indexOf("out"));
    }
    let wantsAll = !modifiers.includes("opacity") && !modifiers.includes("scale");
    let wantsOpacity = wantsAll || modifiers.includes("opacity");
    let wantsScale = wantsAll || modifiers.includes("scale");
    let opacityValue = wantsOpacity ? 0 : 1;
    let scaleValue = wantsScale ? modifierValue(modifiers, "scale", 95) / 100 : 1;
    let delay = modifierValue(modifiers, "delay", 0) / 1e3;
    let origin2 = modifierValue(modifiers, "origin", "center");
    let property = "opacity, transform";
    let durationIn = modifierValue(modifiers, "duration", 150) / 1e3;
    let durationOut = modifierValue(modifiers, "duration", 75) / 1e3;
    let easing = `cubic-bezier(0.4, 0.0, 0.2, 1)`;
    if (transitioningIn) {
      el._x_transition.enter.during = {
        transformOrigin: origin2,
        transitionDelay: `${delay}s`,
        transitionProperty: property,
        transitionDuration: `${durationIn}s`,
        transitionTimingFunction: easing
      };
      el._x_transition.enter.start = {
        opacity: opacityValue,
        transform: `scale(${scaleValue})`
      };
      el._x_transition.enter.end = {
        opacity: 1,
        transform: `scale(1)`
      };
    }
    if (transitioningOut) {
      el._x_transition.leave.during = {
        transformOrigin: origin2,
        transitionDelay: `${delay}s`,
        transitionProperty: property,
        transitionDuration: `${durationOut}s`,
        transitionTimingFunction: easing
      };
      el._x_transition.leave.start = {
        opacity: 1,
        transform: `scale(1)`
      };
      el._x_transition.leave.end = {
        opacity: opacityValue,
        transform: `scale(${scaleValue})`
      };
    }
  }
  function registerTransitionObject(el, setFunction, defaultValue = {}) {
    if (!el._x_transition)
      el._x_transition = {
        enter: { during: defaultValue, start: defaultValue, end: defaultValue },
        leave: { during: defaultValue, start: defaultValue, end: defaultValue },
        in(before = () => {
        }, after = () => {
        }) {
          transition(el, setFunction, {
            during: this.enter.during,
            start: this.enter.start,
            end: this.enter.end
          }, before, after);
        },
        out(before = () => {
        }, after = () => {
        }) {
          transition(el, setFunction, {
            during: this.leave.during,
            start: this.leave.start,
            end: this.leave.end
          }, before, after);
        }
      };
  }
  window.Element.prototype._x_toggleAndCascadeWithTransitions = function(el, value, show, hide) {
    const nextTick2 = document.visibilityState === "visible" ? requestAnimationFrame : setTimeout;
    let clickAwayCompatibleShow = () => nextTick2(show);
    if (value) {
      if (el._x_transition && (el._x_transition.enter || el._x_transition.leave)) {
        el._x_transition.enter && (Object.entries(el._x_transition.enter.during).length || Object.entries(el._x_transition.enter.start).length || Object.entries(el._x_transition.enter.end).length) ? el._x_transition.in(show) : clickAwayCompatibleShow();
      } else {
        el._x_transition ? el._x_transition.in(show) : clickAwayCompatibleShow();
      }
      return;
    }
    el._x_hidePromise = el._x_transition ? new Promise((resolve, reject) => {
      el._x_transition.out(() => {
      }, () => resolve(hide));
      el._x_transitioning && el._x_transitioning.beforeCancel(() => reject({ isFromCancelledTransition: true }));
    }) : Promise.resolve(hide);
    queueMicrotask(() => {
      let closest = closestHide(el);
      if (closest) {
        if (!closest._x_hideChildren)
          closest._x_hideChildren = [];
        closest._x_hideChildren.push(el);
      } else {
        nextTick2(() => {
          let hideAfterChildren = (el2) => {
            let carry = Promise.all([
              el2._x_hidePromise,
              ...(el2._x_hideChildren || []).map(hideAfterChildren)
            ]).then(([i]) => i?.());
            delete el2._x_hidePromise;
            delete el2._x_hideChildren;
            return carry;
          };
          hideAfterChildren(el).catch((e) => {
            if (!e.isFromCancelledTransition)
              throw e;
          });
        });
      }
    });
  };
  function closestHide(el) {
    let parent = el.parentNode;
    if (!parent)
      return;
    return parent._x_hidePromise ? parent : closestHide(parent);
  }
  function transition(el, setFunction, { during, start: start2, end } = {}, before = () => {
  }, after = () => {
  }) {
    if (el._x_transitioning)
      el._x_transitioning.cancel();
    if (Object.keys(during).length === 0 && Object.keys(start2).length === 0 && Object.keys(end).length === 0) {
      before();
      after();
      return;
    }
    let undoStart, undoDuring, undoEnd;
    performTransition(el, {
      start() {
        undoStart = setFunction(el, start2);
      },
      during() {
        undoDuring = setFunction(el, during);
      },
      before,
      end() {
        undoStart();
        undoEnd = setFunction(el, end);
      },
      after,
      cleanup() {
        undoDuring();
        undoEnd();
      }
    });
  }
  function performTransition(el, stages) {
    let interrupted, reachedBefore, reachedEnd;
    let finish = once(() => {
      mutateDom(() => {
        interrupted = true;
        if (!reachedBefore)
          stages.before();
        if (!reachedEnd) {
          stages.end();
          releaseNextTicks();
        }
        stages.after();
        if (el.isConnected)
          stages.cleanup();
        delete el._x_transitioning;
      });
    });
    el._x_transitioning = {
      beforeCancels: [],
      beforeCancel(callback) {
        this.beforeCancels.push(callback);
      },
      cancel: once(function() {
        while (this.beforeCancels.length) {
          this.beforeCancels.shift()();
        }
        ;
        finish();
      }),
      finish
    };
    mutateDom(() => {
      stages.start();
      stages.during();
    });
    holdNextTicks();
    requestAnimationFrame(() => {
      if (interrupted)
        return;
      let duration = Number(getComputedStyle(el).transitionDuration.replace(/,.*/, "").replace("s", "")) * 1e3;
      let delay = Number(getComputedStyle(el).transitionDelay.replace(/,.*/, "").replace("s", "")) * 1e3;
      if (duration === 0)
        duration = Number(getComputedStyle(el).animationDuration.replace("s", "")) * 1e3;
      mutateDom(() => {
        stages.before();
      });
      reachedBefore = true;
      requestAnimationFrame(() => {
        if (interrupted)
          return;
        mutateDom(() => {
          stages.end();
        });
        releaseNextTicks();
        setTimeout(el._x_transitioning.finish, duration + delay);
        reachedEnd = true;
      });
    });
  }
  function modifierValue(modifiers, key, fallback) {
    if (modifiers.indexOf(key) === -1)
      return fallback;
    const rawValue = modifiers[modifiers.indexOf(key) + 1];
    if (!rawValue)
      return fallback;
    if (key === "scale") {
      if (isNaN(rawValue))
        return fallback;
    }
    if (key === "duration" || key === "delay") {
      let match2 = rawValue.match(/([0-9]+)ms/);
      if (match2)
        return match2[1];
    }
    if (key === "origin") {
      if (["top", "right", "left", "center", "bottom"].includes(modifiers[modifiers.indexOf(key) + 2])) {
        return [rawValue, modifiers[modifiers.indexOf(key) + 2]].join(" ");
      }
    }
    return rawValue;
  }
  var isCloning = false;
  function skipDuringClone(callback, fallback = () => {
  }) {
    return (...args) => isCloning ? fallback(...args) : callback(...args);
  }
  function onlyDuringClone(callback) {
    return (...args) => isCloning && callback(...args);
  }
  var interceptors = [];
  function interceptClone(callback) {
    interceptors.push(callback);
  }
  function cloneNode(from, to) {
    interceptors.forEach((i) => i(from, to));
    isCloning = true;
    dontRegisterReactiveSideEffects(() => {
      initTree(to, (el, callback) => {
        callback(el, () => {
        });
      });
    });
    isCloning = false;
  }
  var isCloningLegacy = false;
  function clone(oldEl, newEl) {
    if (!newEl._x_dataStack)
      newEl._x_dataStack = oldEl._x_dataStack;
    isCloning = true;
    isCloningLegacy = true;
    dontRegisterReactiveSideEffects(() => {
      cloneTree(newEl);
    });
    isCloning = false;
    isCloningLegacy = false;
  }
  function cloneTree(el) {
    let hasRunThroughFirstEl = false;
    let shallowWalker = (el2, callback) => {
      walk(el2, (el3, skip) => {
        if (hasRunThroughFirstEl && isRoot(el3))
          return skip();
        hasRunThroughFirstEl = true;
        callback(el3, skip);
      });
    };
    initTree(el, shallowWalker);
  }
  function dontRegisterReactiveSideEffects(callback) {
    let cache = effect;
    overrideEffect((callback2, el) => {
      let storedEffect = cache(callback2);
      release(storedEffect);
      return () => {
      };
    });
    callback();
    overrideEffect(cache);
  }
  function bind2(el, name, value, modifiers = []) {
    if (!el._x_bindings)
      el._x_bindings = reactive({});
    el._x_bindings[name] = value;
    name = modifiers.includes("camel") ? camelCase(name) : name;
    switch (name) {
      case "value":
        bindInputValue(el, value);
        break;
      case "style":
        bindStyles(el, value);
        break;
      case "class":
        bindClasses(el, value);
        break;
      case "selected":
      case "checked":
        bindAttributeAndProperty(el, name, value);
        break;
      default:
        bindAttribute(el, name, value);
        break;
    }
  }
  function bindInputValue(el, value) {
    if (isRadio(el)) {
      if (el.attributes.value === void 0) {
        el.value = value;
      }
      if (window.fromModel) {
        if (typeof value === "boolean") {
          el.checked = safeParseBoolean(el.value) === value;
        } else {
          el.checked = checkedAttrLooseCompare(el.value, value);
        }
      }
    } else if (isCheckbox(el)) {
      if (Number.isInteger(value)) {
        el.value = value;
      } else if (!Array.isArray(value) && typeof value !== "boolean" && ![null, void 0].includes(value)) {
        el.value = String(value);
      } else {
        if (Array.isArray(value)) {
          el.checked = value.some((val) => checkedAttrLooseCompare(val, el.value));
        } else {
          el.checked = !!value;
        }
      }
    } else if (el.tagName === "SELECT") {
      updateSelect(el, value);
    } else {
      if (el.value === value)
        return;
      el.value = value === void 0 ? "" : value;
    }
  }
  function bindClasses(el, value) {
    if (el._x_undoAddedClasses)
      el._x_undoAddedClasses();
    el._x_undoAddedClasses = setClasses(el, value);
  }
  function bindStyles(el, value) {
    if (el._x_undoAddedStyles)
      el._x_undoAddedStyles();
    el._x_undoAddedStyles = setStyles(el, value);
  }
  function bindAttributeAndProperty(el, name, value) {
    bindAttribute(el, name, value);
    setPropertyIfChanged(el, name, value);
  }
  function bindAttribute(el, name, value) {
    if ([null, void 0, false].includes(value) && attributeShouldntBePreservedIfFalsy(name)) {
      el.removeAttribute(name);
    } else {
      if (isBooleanAttr(name))
        value = name;
      setIfChanged(el, name, value);
    }
  }
  function setIfChanged(el, attrName, value) {
    if (el.getAttribute(attrName) != value) {
      el.setAttribute(attrName, value);
    }
  }
  function setPropertyIfChanged(el, propName, value) {
    if (el[propName] !== value) {
      el[propName] = value;
    }
  }
  function updateSelect(el, value) {
    const arrayWrappedValue = [].concat(value).map((value2) => {
      return value2 + "";
    });
    Array.from(el.options).forEach((option) => {
      option.selected = arrayWrappedValue.includes(option.value);
    });
  }
  function camelCase(subject) {
    return subject.toLowerCase().replace(/-(\w)/g, (match2, char) => char.toUpperCase());
  }
  function checkedAttrLooseCompare(valueA, valueB) {
    return valueA == valueB;
  }
  function safeParseBoolean(rawValue) {
    if ([1, "1", "true", "on", "yes", true].includes(rawValue)) {
      return true;
    }
    if ([0, "0", "false", "off", "no", false].includes(rawValue)) {
      return false;
    }
    return rawValue ? Boolean(rawValue) : null;
  }
  var booleanAttributes = /* @__PURE__ */ new Set([
    "allowfullscreen",
    "async",
    "autofocus",
    "autoplay",
    "checked",
    "controls",
    "default",
    "defer",
    "disabled",
    "formnovalidate",
    "inert",
    "ismap",
    "itemscope",
    "loop",
    "multiple",
    "muted",
    "nomodule",
    "novalidate",
    "open",
    "playsinline",
    "readonly",
    "required",
    "reversed",
    "selected",
    "shadowrootclonable",
    "shadowrootdelegatesfocus",
    "shadowrootserializable"
  ]);
  function isBooleanAttr(attrName) {
    return booleanAttributes.has(attrName);
  }
  function attributeShouldntBePreservedIfFalsy(name) {
    return !["aria-pressed", "aria-checked", "aria-expanded", "aria-selected"].includes(name);
  }
  function getBinding(el, name, fallback) {
    if (el._x_bindings && el._x_bindings[name] !== void 0)
      return el._x_bindings[name];
    return getAttributeBinding(el, name, fallback);
  }
  function extractProp(el, name, fallback, extract = true) {
    if (el._x_bindings && el._x_bindings[name] !== void 0)
      return el._x_bindings[name];
    if (el._x_inlineBindings && el._x_inlineBindings[name] !== void 0) {
      let binding = el._x_inlineBindings[name];
      binding.extract = extract;
      return dontAutoEvaluateFunctions(() => {
        return evaluate(el, binding.expression);
      });
    }
    return getAttributeBinding(el, name, fallback);
  }
  function getAttributeBinding(el, name, fallback) {
    let attr = el.getAttribute(name);
    if (attr === null)
      return typeof fallback === "function" ? fallback() : fallback;
    if (attr === "")
      return true;
    if (isBooleanAttr(name)) {
      return !![name, "true"].includes(attr);
    }
    return attr;
  }
  function isCheckbox(el) {
    return el.type === "checkbox" || el.localName === "ui-checkbox" || el.localName === "ui-switch";
  }
  function isRadio(el) {
    return el.type === "radio" || el.localName === "ui-radio";
  }
  function debounce(func, wait) {
    let timeout;
    return function() {
      const context = this, args = arguments;
      const later = function() {
        timeout = null;
        func.apply(context, args);
      };
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
    };
  }
  function throttle2(func, limit) {
    let inThrottle;
    return function() {
      let context = this, args = arguments;
      if (!inThrottle) {
        func.apply(context, args);
        inThrottle = true;
        setTimeout(() => inThrottle = false, limit);
      }
    };
  }
  function entangle({ get: outerGet, set: outerSet }, { get: innerGet, set: innerSet }) {
    let firstRun = true;
    let outerHash;
    let innerHash;
    let reference = effect(() => {
      let outer = outerGet();
      let inner = innerGet();
      if (firstRun) {
        innerSet(cloneIfObject(outer));
        firstRun = false;
      } else {
        let outerHashLatest = JSON.stringify(outer);
        let innerHashLatest = JSON.stringify(inner);
        if (outerHashLatest !== outerHash) {
          innerSet(cloneIfObject(outer));
        } else if (outerHashLatest !== innerHashLatest) {
          outerSet(cloneIfObject(inner));
        } else {
        }
      }
      outerHash = JSON.stringify(outerGet());
      innerHash = JSON.stringify(innerGet());
    });
    return () => {
      release(reference);
    };
  }
  function cloneIfObject(value) {
    return typeof value === "object" ? JSON.parse(JSON.stringify(value)) : value;
  }
  function plugin(callback) {
    let callbacks = Array.isArray(callback) ? callback : [callback];
    callbacks.forEach((i) => i(alpine_default));
  }
  var stores = {};
  var isReactive = false;
  function store(name, value) {
    if (!isReactive) {
      stores = reactive(stores);
      isReactive = true;
    }
    if (value === void 0) {
      return stores[name];
    }
    stores[name] = value;
    initInterceptors(stores[name]);
    if (typeof value === "object" && value !== null && value.hasOwnProperty("init") && typeof value.init === "function") {
      stores[name].init();
    }
  }
  function getStores() {
    return stores;
  }
  var binds = {};
  function bind22(name, bindings) {
    let getBindings = typeof bindings !== "function" ? () => bindings : bindings;
    if (name instanceof Element) {
      return applyBindingsObject(name, getBindings());
    } else {
      binds[name] = getBindings;
    }
    return () => {
    };
  }
  function injectBindingProviders(obj) {
    Object.entries(binds).forEach(([name, callback]) => {
      Object.defineProperty(obj, name, {
        get() {
          return (...args) => {
            return callback(...args);
          };
        }
      });
    });
    return obj;
  }
  function applyBindingsObject(el, obj, original) {
    let cleanupRunners = [];
    while (cleanupRunners.length)
      cleanupRunners.pop()();
    let attributes = Object.entries(obj).map(([name, value]) => ({ name, value }));
    let staticAttributes = attributesOnly(attributes);
    attributes = attributes.map((attribute) => {
      if (staticAttributes.find((attr) => attr.name === attribute.name)) {
        return {
          name: `x-bind:${attribute.name}`,
          value: `"${attribute.value}"`
        };
      }
      return attribute;
    });
    directives(el, attributes, original).map((handle) => {
      cleanupRunners.push(handle.runCleanups);
      handle();
    });
    return () => {
      while (cleanupRunners.length)
        cleanupRunners.pop()();
    };
  }
  var datas = {};
  function data(name, callback) {
    datas[name] = callback;
  }
  function injectDataProviders(obj, context) {
    Object.entries(datas).forEach(([name, callback]) => {
      Object.defineProperty(obj, name, {
        get() {
          return (...args) => {
            return callback.bind(context)(...args);
          };
        },
        enumerable: false
      });
    });
    return obj;
  }
  var Alpine = {
    get reactive() {
      return reactive;
    },
    get release() {
      return release;
    },
    get effect() {
      return effect;
    },
    get raw() {
      return raw;
    },
    version: "3.15.2",
    flushAndStopDeferringMutations,
    dontAutoEvaluateFunctions,
    disableEffectScheduling,
    startObservingMutations,
    stopObservingMutations,
    setReactivityEngine,
    onAttributeRemoved,
    onAttributesAdded,
    closestDataStack,
    skipDuringClone,
    onlyDuringClone,
    addRootSelector,
    addInitSelector,
    setErrorHandler,
    interceptClone,
    addScopeToNode,
    deferMutations,
    mapAttributes,
    evaluateLater,
    interceptInit,
    setEvaluator,
    mergeProxies,
    extractProp,
    findClosest,
    onElRemoved,
    closestRoot,
    destroyTree,
    interceptor,
    // INTERNAL: not public API and is subject to change without major release.
    transition,
    // INTERNAL
    setStyles,
    // INTERNAL
    mutateDom,
    directive,
    entangle,
    throttle: throttle2,
    debounce,
    evaluate,
    initTree,
    nextTick,
    prefixed: prefix,
    prefix: setPrefix,
    plugin,
    magic,
    store,
    start,
    clone,
    // INTERNAL
    cloneNode,
    // INTERNAL
    bound: getBinding,
    $data: scope,
    watch,
    walk,
    data,
    bind: bind22
  };
  var alpine_default = Alpine;
  function makeMap(str, expectsLowerCase) {
    const map = /* @__PURE__ */ Object.create(null);
    const list = str.split(",");
    for (let i = 0; i < list.length; i++) {
      map[list[i]] = true;
    }
    return expectsLowerCase ? (val) => !!map[val.toLowerCase()] : (val) => !!map[val];
  }
  var specialBooleanAttrs = `itemscope,allowfullscreen,formnovalidate,ismap,nomodule,novalidate,readonly`;
  var isBooleanAttr2 = /* @__PURE__ */ makeMap(specialBooleanAttrs + `,async,autofocus,autoplay,controls,default,defer,disabled,hidden,loop,open,required,reversed,scoped,seamless,checked,muted,multiple,selected`);
  var EMPTY_OBJ = true ? Object.freeze({}) : {};
  var EMPTY_ARR = true ? Object.freeze([]) : [];
  var hasOwnProperty2 = Object.prototype.hasOwnProperty;
  var hasOwn = (val, key) => hasOwnProperty2.call(val, key);
  var isArray2 = Array.isArray;
  var isMap = (val) => toTypeString(val) === "[object Map]";
  var isString2 = (val) => typeof val === "string";
  var isSymbol = (val) => typeof val === "symbol";
  var isObject2 = (val) => val !== null && typeof val === "object";
  var objectToString = Object.prototype.toString;
  var toTypeString = (value) => objectToString.call(value);
  var toRawType = (value) => {
    return toTypeString(value).slice(8, -1);
  };
  var isIntegerKey = (key) => isString2(key) && key !== "NaN" && key[0] !== "-" && "" + parseInt(key, 10) === key;
  var cacheStringFunction = (fn) => {
    const cache = /* @__PURE__ */ Object.create(null);
    return (str) => {
      const hit = cache[str];
      return hit || (cache[str] = fn(str));
    };
  };
  var camelizeRE = /-(\w)/g;
  var camelize = cacheStringFunction((str) => {
    return str.replace(camelizeRE, (_, c) => c ? c.toUpperCase() : "");
  });
  var hyphenateRE = /\B([A-Z])/g;
  var hyphenate = cacheStringFunction((str) => str.replace(hyphenateRE, "-$1").toLowerCase());
  var capitalize = cacheStringFunction((str) => str.charAt(0).toUpperCase() + str.slice(1));
  var toHandlerKey = cacheStringFunction((str) => str ? `on${capitalize(str)}` : ``);
  var hasChanged = (value, oldValue) => value !== oldValue && (value === value || oldValue === oldValue);
  var targetMap = /* @__PURE__ */ new WeakMap();
  var effectStack = [];
  var activeEffect;
  var ITERATE_KEY = Symbol(true ? "iterate" : "");
  var MAP_KEY_ITERATE_KEY = Symbol(true ? "Map key iterate" : "");
  function isEffect(fn) {
    return fn && fn._isEffect === true;
  }
  function effect2(fn, options = EMPTY_OBJ) {
    if (isEffect(fn)) {
      fn = fn.raw;
    }
    const effect3 = createReactiveEffect(fn, options);
    if (!options.lazy) {
      effect3();
    }
    return effect3;
  }
  function stop(effect3) {
    if (effect3.active) {
      cleanup(effect3);
      if (effect3.options.onStop) {
        effect3.options.onStop();
      }
      effect3.active = false;
    }
  }
  var uid = 0;
  function createReactiveEffect(fn, options) {
    const effect3 = function reactiveEffect() {
      if (!effect3.active) {
        return fn();
      }
      if (!effectStack.includes(effect3)) {
        cleanup(effect3);
        try {
          enableTracking();
          effectStack.push(effect3);
          activeEffect = effect3;
          return fn();
        } finally {
          effectStack.pop();
          resetTracking();
          activeEffect = effectStack[effectStack.length - 1];
        }
      }
    };
    effect3.id = uid++;
    effect3.allowRecurse = !!options.allowRecurse;
    effect3._isEffect = true;
    effect3.active = true;
    effect3.raw = fn;
    effect3.deps = [];
    effect3.options = options;
    return effect3;
  }
  function cleanup(effect3) {
    const { deps } = effect3;
    if (deps.length) {
      for (let i = 0; i < deps.length; i++) {
        deps[i].delete(effect3);
      }
      deps.length = 0;
    }
  }
  var shouldTrack = true;
  var trackStack = [];
  function pauseTracking() {
    trackStack.push(shouldTrack);
    shouldTrack = false;
  }
  function enableTracking() {
    trackStack.push(shouldTrack);
    shouldTrack = true;
  }
  function resetTracking() {
    const last = trackStack.pop();
    shouldTrack = last === void 0 ? true : last;
  }
  function track(target, type, key) {
    if (!shouldTrack || activeEffect === void 0) {
      return;
    }
    let depsMap = targetMap.get(target);
    if (!depsMap) {
      targetMap.set(target, depsMap = /* @__PURE__ */ new Map());
    }
    let dep = depsMap.get(key);
    if (!dep) {
      depsMap.set(key, dep = /* @__PURE__ */ new Set());
    }
    if (!dep.has(activeEffect)) {
      dep.add(activeEffect);
      activeEffect.deps.push(dep);
      if (activeEffect.options.onTrack) {
        activeEffect.options.onTrack({
          effect: activeEffect,
          target,
          type,
          key
        });
      }
    }
  }
  function trigger(target, type, key, newValue, oldValue, oldTarget) {
    const depsMap = targetMap.get(target);
    if (!depsMap) {
      return;
    }
    const effects = /* @__PURE__ */ new Set();
    const add2 = (effectsToAdd) => {
      if (effectsToAdd) {
        effectsToAdd.forEach((effect3) => {
          if (effect3 !== activeEffect || effect3.allowRecurse) {
            effects.add(effect3);
          }
        });
      }
    };
    if (type === "clear") {
      depsMap.forEach(add2);
    } else if (key === "length" && isArray2(target)) {
      depsMap.forEach((dep, key2) => {
        if (key2 === "length" || key2 >= newValue) {
          add2(dep);
        }
      });
    } else {
      if (key !== void 0) {
        add2(depsMap.get(key));
      }
      switch (type) {
        case "add":
          if (!isArray2(target)) {
            add2(depsMap.get(ITERATE_KEY));
            if (isMap(target)) {
              add2(depsMap.get(MAP_KEY_ITERATE_KEY));
            }
          } else if (isIntegerKey(key)) {
            add2(depsMap.get("length"));
          }
          break;
        case "delete":
          if (!isArray2(target)) {
            add2(depsMap.get(ITERATE_KEY));
            if (isMap(target)) {
              add2(depsMap.get(MAP_KEY_ITERATE_KEY));
            }
          }
          break;
        case "set":
          if (isMap(target)) {
            add2(depsMap.get(ITERATE_KEY));
          }
          break;
      }
    }
    const run = (effect3) => {
      if (effect3.options.onTrigger) {
        effect3.options.onTrigger({
          effect: effect3,
          target,
          key,
          type,
          newValue,
          oldValue,
          oldTarget
        });
      }
      if (effect3.options.scheduler) {
        effect3.options.scheduler(effect3);
      } else {
        effect3();
      }
    };
    effects.forEach(run);
  }
  var isNonTrackableKeys = /* @__PURE__ */ makeMap(`__proto__,__v_isRef,__isVue`);
  var builtInSymbols = new Set(Object.getOwnPropertyNames(Symbol).map((key) => Symbol[key]).filter(isSymbol));
  var get2 = /* @__PURE__ */ createGetter();
  var readonlyGet = /* @__PURE__ */ createGetter(true);
  var arrayInstrumentations = /* @__PURE__ */ createArrayInstrumentations();
  function createArrayInstrumentations() {
    const instrumentations = {};
    ["includes", "indexOf", "lastIndexOf"].forEach((key) => {
      instrumentations[key] = function(...args) {
        const arr = toRaw(this);
        for (let i = 0, l = this.length; i < l; i++) {
          track(arr, "get", i + "");
        }
        const res = arr[key](...args);
        if (res === -1 || res === false) {
          return arr[key](...args.map(toRaw));
        } else {
          return res;
        }
      };
    });
    ["push", "pop", "shift", "unshift", "splice"].forEach((key) => {
      instrumentations[key] = function(...args) {
        pauseTracking();
        const res = toRaw(this)[key].apply(this, args);
        resetTracking();
        return res;
      };
    });
    return instrumentations;
  }
  function createGetter(isReadonly = false, shallow = false) {
    return function get3(target, key, receiver) {
      if (key === "__v_isReactive") {
        return !isReadonly;
      } else if (key === "__v_isReadonly") {
        return isReadonly;
      } else if (key === "__v_raw" && receiver === (isReadonly ? shallow ? shallowReadonlyMap : readonlyMap : shallow ? shallowReactiveMap : reactiveMap).get(target)) {
        return target;
      }
      const targetIsArray = isArray2(target);
      if (!isReadonly && targetIsArray && hasOwn(arrayInstrumentations, key)) {
        return Reflect.get(arrayInstrumentations, key, receiver);
      }
      const res = Reflect.get(target, key, receiver);
      if (isSymbol(key) ? builtInSymbols.has(key) : isNonTrackableKeys(key)) {
        return res;
      }
      if (!isReadonly) {
        track(target, "get", key);
      }
      if (shallow) {
        return res;
      }
      if (isRef(res)) {
        const shouldUnwrap = !targetIsArray || !isIntegerKey(key);
        return shouldUnwrap ? res.value : res;
      }
      if (isObject2(res)) {
        return isReadonly ? readonly(res) : reactive2(res);
      }
      return res;
    };
  }
  var set2 = /* @__PURE__ */ createSetter();
  function createSetter(shallow = false) {
    return function set3(target, key, value, receiver) {
      let oldValue = target[key];
      if (!shallow) {
        value = toRaw(value);
        oldValue = toRaw(oldValue);
        if (!isArray2(target) && isRef(oldValue) && !isRef(value)) {
          oldValue.value = value;
          return true;
        }
      }
      const hadKey = isArray2(target) && isIntegerKey(key) ? Number(key) < target.length : hasOwn(target, key);
      const result = Reflect.set(target, key, value, receiver);
      if (target === toRaw(receiver)) {
        if (!hadKey) {
          trigger(target, "add", key, value);
        } else if (hasChanged(value, oldValue)) {
          trigger(target, "set", key, value, oldValue);
        }
      }
      return result;
    };
  }
  function deleteProperty(target, key) {
    const hadKey = hasOwn(target, key);
    const oldValue = target[key];
    const result = Reflect.deleteProperty(target, key);
    if (result && hadKey) {
      trigger(target, "delete", key, void 0, oldValue);
    }
    return result;
  }
  function has(target, key) {
    const result = Reflect.has(target, key);
    if (!isSymbol(key) || !builtInSymbols.has(key)) {
      track(target, "has", key);
    }
    return result;
  }
  function ownKeys(target) {
    track(target, "iterate", isArray2(target) ? "length" : ITERATE_KEY);
    return Reflect.ownKeys(target);
  }
  var mutableHandlers = {
    get: get2,
    set: set2,
    deleteProperty,
    has,
    ownKeys
  };
  var readonlyHandlers = {
    get: readonlyGet,
    set(target, key) {
      if (true) {
        console.warn(`Set operation on key "${String(key)}" failed: target is readonly.`, target);
      }
      return true;
    },
    deleteProperty(target, key) {
      if (true) {
        console.warn(`Delete operation on key "${String(key)}" failed: target is readonly.`, target);
      }
      return true;
    }
  };
  var toReactive = (value) => isObject2(value) ? reactive2(value) : value;
  var toReadonly = (value) => isObject2(value) ? readonly(value) : value;
  var toShallow = (value) => value;
  var getProto = (v) => Reflect.getPrototypeOf(v);
  function get$1(target, key, isReadonly = false, isShallow = false) {
    target = target[
      "__v_raw"
      /* RAW */
    ];
    const rawTarget = toRaw(target);
    const rawKey = toRaw(key);
    if (key !== rawKey) {
      !isReadonly && track(rawTarget, "get", key);
    }
    !isReadonly && track(rawTarget, "get", rawKey);
    const { has: has2 } = getProto(rawTarget);
    const wrap = isShallow ? toShallow : isReadonly ? toReadonly : toReactive;
    if (has2.call(rawTarget, key)) {
      return wrap(target.get(key));
    } else if (has2.call(rawTarget, rawKey)) {
      return wrap(target.get(rawKey));
    } else if (target !== rawTarget) {
      target.get(key);
    }
  }
  function has$1(key, isReadonly = false) {
    const target = this[
      "__v_raw"
      /* RAW */
    ];
    const rawTarget = toRaw(target);
    const rawKey = toRaw(key);
    if (key !== rawKey) {
      !isReadonly && track(rawTarget, "has", key);
    }
    !isReadonly && track(rawTarget, "has", rawKey);
    return key === rawKey ? target.has(key) : target.has(key) || target.has(rawKey);
  }
  function size(target, isReadonly = false) {
    target = target[
      "__v_raw"
      /* RAW */
    ];
    !isReadonly && track(toRaw(target), "iterate", ITERATE_KEY);
    return Reflect.get(target, "size", target);
  }
  function add(value) {
    value = toRaw(value);
    const target = toRaw(this);
    const proto = getProto(target);
    const hadKey = proto.has.call(target, value);
    if (!hadKey) {
      target.add(value);
      trigger(target, "add", value, value);
    }
    return this;
  }
  function set$1(key, value) {
    value = toRaw(value);
    const target = toRaw(this);
    const { has: has2, get: get3 } = getProto(target);
    let hadKey = has2.call(target, key);
    if (!hadKey) {
      key = toRaw(key);
      hadKey = has2.call(target, key);
    } else if (true) {
      checkIdentityKeys(target, has2, key);
    }
    const oldValue = get3.call(target, key);
    target.set(key, value);
    if (!hadKey) {
      trigger(target, "add", key, value);
    } else if (hasChanged(value, oldValue)) {
      trigger(target, "set", key, value, oldValue);
    }
    return this;
  }
  function deleteEntry(key) {
    const target = toRaw(this);
    const { has: has2, get: get3 } = getProto(target);
    let hadKey = has2.call(target, key);
    if (!hadKey) {
      key = toRaw(key);
      hadKey = has2.call(target, key);
    } else if (true) {
      checkIdentityKeys(target, has2, key);
    }
    const oldValue = get3 ? get3.call(target, key) : void 0;
    const result = target.delete(key);
    if (hadKey) {
      trigger(target, "delete", key, void 0, oldValue);
    }
    return result;
  }
  function clear() {
    const target = toRaw(this);
    const hadItems = target.size !== 0;
    const oldTarget = true ? isMap(target) ? new Map(target) : new Set(target) : void 0;
    const result = target.clear();
    if (hadItems) {
      trigger(target, "clear", void 0, void 0, oldTarget);
    }
    return result;
  }
  function createForEach(isReadonly, isShallow) {
    return function forEach2(callback, thisArg) {
      const observed = this;
      const target = observed[
        "__v_raw"
        /* RAW */
      ];
      const rawTarget = toRaw(target);
      const wrap = isShallow ? toShallow : isReadonly ? toReadonly : toReactive;
      !isReadonly && track(rawTarget, "iterate", ITERATE_KEY);
      return target.forEach((value, key) => {
        return callback.call(thisArg, wrap(value), wrap(key), observed);
      });
    };
  }
  function createIterableMethod(method, isReadonly, isShallow) {
    return function(...args) {
      const target = this[
        "__v_raw"
        /* RAW */
      ];
      const rawTarget = toRaw(target);
      const targetIsMap = isMap(rawTarget);
      const isPair = method === "entries" || method === Symbol.iterator && targetIsMap;
      const isKeyOnly = method === "keys" && targetIsMap;
      const innerIterator = target[method](...args);
      const wrap = isShallow ? toShallow : isReadonly ? toReadonly : toReactive;
      !isReadonly && track(rawTarget, "iterate", isKeyOnly ? MAP_KEY_ITERATE_KEY : ITERATE_KEY);
      return {
        // iterator protocol
        next() {
          const { value, done } = innerIterator.next();
          return done ? { value, done } : {
            value: isPair ? [wrap(value[0]), wrap(value[1])] : wrap(value),
            done
          };
        },
        // iterable protocol
        [Symbol.iterator]() {
          return this;
        }
      };
    };
  }
  function createReadonlyMethod(type) {
    return function(...args) {
      if (true) {
        const key = args[0] ? `on key "${args[0]}" ` : ``;
        console.warn(`${capitalize(type)} operation ${key}failed: target is readonly.`, toRaw(this));
      }
      return type === "delete" ? false : this;
    };
  }
  function createInstrumentations() {
    const mutableInstrumentations2 = {
      get(key) {
        return get$1(this, key);
      },
      get size() {
        return size(this);
      },
      has: has$1,
      add,
      set: set$1,
      delete: deleteEntry,
      clear,
      forEach: createForEach(false, false)
    };
    const shallowInstrumentations2 = {
      get(key) {
        return get$1(this, key, false, true);
      },
      get size() {
        return size(this);
      },
      has: has$1,
      add,
      set: set$1,
      delete: deleteEntry,
      clear,
      forEach: createForEach(false, true)
    };
    const readonlyInstrumentations2 = {
      get(key) {
        return get$1(this, key, true);
      },
      get size() {
        return size(this, true);
      },
      has(key) {
        return has$1.call(this, key, true);
      },
      add: createReadonlyMethod(
        "add"
        /* ADD */
      ),
      set: createReadonlyMethod(
        "set"
        /* SET */
      ),
      delete: createReadonlyMethod(
        "delete"
        /* DELETE */
      ),
      clear: createReadonlyMethod(
        "clear"
        /* CLEAR */
      ),
      forEach: createForEach(true, false)
    };
    const shallowReadonlyInstrumentations2 = {
      get(key) {
        return get$1(this, key, true, true);
      },
      get size() {
        return size(this, true);
      },
      has(key) {
        return has$1.call(this, key, true);
      },
      add: createReadonlyMethod(
        "add"
        /* ADD */
      ),
      set: createReadonlyMethod(
        "set"
        /* SET */
      ),
      delete: createReadonlyMethod(
        "delete"
        /* DELETE */
      ),
      clear: createReadonlyMethod(
        "clear"
        /* CLEAR */
      ),
      forEach: createForEach(true, true)
    };
    const iteratorMethods = ["keys", "values", "entries", Symbol.iterator];
    iteratorMethods.forEach((method) => {
      mutableInstrumentations2[method] = createIterableMethod(method, false, false);
      readonlyInstrumentations2[method] = createIterableMethod(method, true, false);
      shallowInstrumentations2[method] = createIterableMethod(method, false, true);
      shallowReadonlyInstrumentations2[method] = createIterableMethod(method, true, true);
    });
    return [
      mutableInstrumentations2,
      readonlyInstrumentations2,
      shallowInstrumentations2,
      shallowReadonlyInstrumentations2
    ];
  }
  var [mutableInstrumentations, readonlyInstrumentations, shallowInstrumentations, shallowReadonlyInstrumentations] = /* @__PURE__ */ createInstrumentations();
  function createInstrumentationGetter(isReadonly, shallow) {
    const instrumentations = shallow ? isReadonly ? shallowReadonlyInstrumentations : shallowInstrumentations : isReadonly ? readonlyInstrumentations : mutableInstrumentations;
    return (target, key, receiver) => {
      if (key === "__v_isReactive") {
        return !isReadonly;
      } else if (key === "__v_isReadonly") {
        return isReadonly;
      } else if (key === "__v_raw") {
        return target;
      }
      return Reflect.get(hasOwn(instrumentations, key) && key in target ? instrumentations : target, key, receiver);
    };
  }
  var mutableCollectionHandlers = {
    get: /* @__PURE__ */ createInstrumentationGetter(false, false)
  };
  var readonlyCollectionHandlers = {
    get: /* @__PURE__ */ createInstrumentationGetter(true, false)
  };
  function checkIdentityKeys(target, has2, key) {
    const rawKey = toRaw(key);
    if (rawKey !== key && has2.call(target, rawKey)) {
      const type = toRawType(target);
      console.warn(`Reactive ${type} contains both the raw and reactive versions of the same object${type === `Map` ? ` as keys` : ``}, which can lead to inconsistencies. Avoid differentiating between the raw and reactive versions of an object and only use the reactive version if possible.`);
    }
  }
  var reactiveMap = /* @__PURE__ */ new WeakMap();
  var shallowReactiveMap = /* @__PURE__ */ new WeakMap();
  var readonlyMap = /* @__PURE__ */ new WeakMap();
  var shallowReadonlyMap = /* @__PURE__ */ new WeakMap();
  function targetTypeMap(rawType) {
    switch (rawType) {
      case "Object":
      case "Array":
        return 1;
      case "Map":
      case "Set":
      case "WeakMap":
      case "WeakSet":
        return 2;
      default:
        return 0;
    }
  }
  function getTargetType(value) {
    return value[
      "__v_skip"
      /* SKIP */
    ] || !Object.isExtensible(value) ? 0 : targetTypeMap(toRawType(value));
  }
  function reactive2(target) {
    if (target && target[
      "__v_isReadonly"
      /* IS_READONLY */
    ]) {
      return target;
    }
    return createReactiveObject(target, false, mutableHandlers, mutableCollectionHandlers, reactiveMap);
  }
  function readonly(target) {
    return createReactiveObject(target, true, readonlyHandlers, readonlyCollectionHandlers, readonlyMap);
  }
  function createReactiveObject(target, isReadonly, baseHandlers, collectionHandlers, proxyMap) {
    if (!isObject2(target)) {
      if (true) {
        console.warn(`value cannot be made reactive: ${String(target)}`);
      }
      return target;
    }
    if (target[
      "__v_raw"
      /* RAW */
    ] && !(isReadonly && target[
      "__v_isReactive"
      /* IS_REACTIVE */
    ])) {
      return target;
    }
    const existingProxy = proxyMap.get(target);
    if (existingProxy) {
      return existingProxy;
    }
    const targetType = getTargetType(target);
    if (targetType === 0) {
      return target;
    }
    const proxy = new Proxy(target, targetType === 2 ? collectionHandlers : baseHandlers);
    proxyMap.set(target, proxy);
    return proxy;
  }
  function toRaw(observed) {
    return observed && toRaw(observed[
      "__v_raw"
      /* RAW */
    ]) || observed;
  }
  function isRef(r) {
    return Boolean(r && r.__v_isRef === true);
  }
  magic("nextTick", () => nextTick);
  magic("dispatch", (el) => dispatch.bind(dispatch, el));
  magic("watch", (el, { evaluateLater: evaluateLater2, cleanup: cleanup2 }) => (key, callback) => {
    let evaluate2 = evaluateLater2(key);
    let getter = () => {
      let value;
      evaluate2((i) => value = i);
      return value;
    };
    let unwatch = watch(getter, callback);
    cleanup2(unwatch);
  });
  magic("store", getStores);
  magic("data", (el) => scope(el));
  magic("root", (el) => closestRoot(el));
  magic("refs", (el) => {
    if (el._x_refs_proxy)
      return el._x_refs_proxy;
    el._x_refs_proxy = mergeProxies(getArrayOfRefObject(el));
    return el._x_refs_proxy;
  });
  function getArrayOfRefObject(el) {
    let refObjects = [];
    findClosest(el, (i) => {
      if (i._x_refs)
        refObjects.push(i._x_refs);
    });
    return refObjects;
  }
  var globalIdMemo = {};
  function findAndIncrementId(name) {
    if (!globalIdMemo[name])
      globalIdMemo[name] = 0;
    return ++globalIdMemo[name];
  }
  function closestIdRoot(el, name) {
    return findClosest(el, (element) => {
      if (element._x_ids && element._x_ids[name])
        return true;
    });
  }
  function setIdRoot(el, name) {
    if (!el._x_ids)
      el._x_ids = {};
    if (!el._x_ids[name])
      el._x_ids[name] = findAndIncrementId(name);
  }
  magic("id", (el, { cleanup: cleanup2 }) => (name, key = null) => {
    let cacheKey = `${name}${key ? `-${key}` : ""}`;
    return cacheIdByNameOnElement(el, cacheKey, cleanup2, () => {
      let root2 = closestIdRoot(el, name);
      let id = root2 ? root2._x_ids[name] : findAndIncrementId(name);
      return key ? `${name}-${id}-${key}` : `${name}-${id}`;
    });
  });
  interceptClone((from, to) => {
    if (from._x_id) {
      to._x_id = from._x_id;
    }
  });
  function cacheIdByNameOnElement(el, cacheKey, cleanup2, callback) {
    if (!el._x_id)
      el._x_id = {};
    if (el._x_id[cacheKey])
      return el._x_id[cacheKey];
    let output = callback();
    el._x_id[cacheKey] = output;
    cleanup2(() => {
      delete el._x_id[cacheKey];
    });
    return output;
  }
  magic("el", (el) => el);
  warnMissingPluginMagic("Focus", "focus", "focus");
  warnMissingPluginMagic("Persist", "persist", "persist");
  function warnMissingPluginMagic(name, magicName, slug) {
    magic(magicName, (el) => warn(`You can't use [$${magicName}] without first installing the "${name}" plugin here: https://alpinejs.dev/plugins/${slug}`, el));
  }
  directive("modelable", (el, { expression }, { effect: effect3, evaluateLater: evaluateLater2, cleanup: cleanup2 }) => {
    let func = evaluateLater2(expression);
    let innerGet = () => {
      let result;
      func((i) => result = i);
      return result;
    };
    let evaluateInnerSet = evaluateLater2(`${expression} = __placeholder`);
    let innerSet = (val) => evaluateInnerSet(() => {
    }, { scope: { "__placeholder": val } });
    let initialValue = innerGet();
    innerSet(initialValue);
    queueMicrotask(() => {
      if (!el._x_model)
        return;
      el._x_removeModelListeners["default"]();
      let outerGet = el._x_model.get;
      let outerSet = el._x_model.set;
      let releaseEntanglement = entangle(
        {
          get() {
            return outerGet();
          },
          set(value) {
            outerSet(value);
          }
        },
        {
          get() {
            return innerGet();
          },
          set(value) {
            innerSet(value);
          }
        }
      );
      cleanup2(releaseEntanglement);
    });
  });
  directive("teleport", (el, { modifiers, expression }, { cleanup: cleanup2 }) => {
    if (el.tagName.toLowerCase() !== "template")
      warn("x-teleport can only be used on a <template> tag", el);
    let target = getTarget(expression);
    let clone2 = el.content.cloneNode(true).firstElementChild;
    el._x_teleport = clone2;
    clone2._x_teleportBack = el;
    el.setAttribute("data-teleport-template", true);
    clone2.setAttribute("data-teleport-target", true);
    if (el._x_forwardEvents) {
      el._x_forwardEvents.forEach((eventName) => {
        clone2.addEventListener(eventName, (e) => {
          e.stopPropagation();
          el.dispatchEvent(new e.constructor(e.type, e));
        });
      });
    }
    addScopeToNode(clone2, {}, el);
    let placeInDom = (clone3, target2, modifiers2) => {
      if (modifiers2.includes("prepend")) {
        target2.parentNode.insertBefore(clone3, target2);
      } else if (modifiers2.includes("append")) {
        target2.parentNode.insertBefore(clone3, target2.nextSibling);
      } else {
        target2.appendChild(clone3);
      }
    };
    mutateDom(() => {
      placeInDom(clone2, target, modifiers);
      skipDuringClone(() => {
        initTree(clone2);
      })();
    });
    el._x_teleportPutBack = () => {
      let target2 = getTarget(expression);
      mutateDom(() => {
        placeInDom(el._x_teleport, target2, modifiers);
      });
    };
    cleanup2(
      () => mutateDom(() => {
        clone2.remove();
        destroyTree(clone2);
      })
    );
  });
  var teleportContainerDuringClone = document.createElement("div");
  function getTarget(expression) {
    let target = skipDuringClone(() => {
      return document.querySelector(expression);
    }, () => {
      return teleportContainerDuringClone;
    })();
    if (!target)
      warn(`Cannot find x-teleport element for selector: "${expression}"`);
    return target;
  }
  var handler = () => {
  };
  handler.inline = (el, { modifiers }, { cleanup: cleanup2 }) => {
    modifiers.includes("self") ? el._x_ignoreSelf = true : el._x_ignore = true;
    cleanup2(() => {
      modifiers.includes("self") ? delete el._x_ignoreSelf : delete el._x_ignore;
    });
  };
  directive("ignore", handler);
  directive("effect", skipDuringClone((el, { expression }, { effect: effect3 }) => {
    effect3(evaluateLater(el, expression));
  }));
  function on(el, event, modifiers, callback) {
    let listenerTarget = el;
    let handler4 = (e) => callback(e);
    let options = {};
    let wrapHandler = (callback2, wrapper) => (e) => wrapper(callback2, e);
    if (modifiers.includes("dot"))
      event = dotSyntax(event);
    if (modifiers.includes("camel"))
      event = camelCase2(event);
    if (modifiers.includes("passive"))
      options.passive = true;
    if (modifiers.includes("capture"))
      options.capture = true;
    if (modifiers.includes("window"))
      listenerTarget = window;
    if (modifiers.includes("document"))
      listenerTarget = document;
    if (modifiers.includes("debounce")) {
      let nextModifier = modifiers[modifiers.indexOf("debounce") + 1] || "invalid-wait";
      let wait = isNumeric(nextModifier.split("ms")[0]) ? Number(nextModifier.split("ms")[0]) : 250;
      handler4 = debounce(handler4, wait);
    }
    if (modifiers.includes("throttle")) {
      let nextModifier = modifiers[modifiers.indexOf("throttle") + 1] || "invalid-wait";
      let wait = isNumeric(nextModifier.split("ms")[0]) ? Number(nextModifier.split("ms")[0]) : 250;
      handler4 = throttle2(handler4, wait);
    }
    if (modifiers.includes("prevent"))
      handler4 = wrapHandler(handler4, (next, e) => {
        e.preventDefault();
        next(e);
      });
    if (modifiers.includes("stop"))
      handler4 = wrapHandler(handler4, (next, e) => {
        e.stopPropagation();
        next(e);
      });
    if (modifiers.includes("once")) {
      handler4 = wrapHandler(handler4, (next, e) => {
        next(e);
        listenerTarget.removeEventListener(event, handler4, options);
      });
    }
    if (modifiers.includes("away") || modifiers.includes("outside")) {
      listenerTarget = document;
      handler4 = wrapHandler(handler4, (next, e) => {
        if (el.contains(e.target))
          return;
        if (e.target.isConnected === false)
          return;
        if (el.offsetWidth < 1 && el.offsetHeight < 1)
          return;
        if (el._x_isShown === false)
          return;
        next(e);
      });
    }
    if (modifiers.includes("self"))
      handler4 = wrapHandler(handler4, (next, e) => {
        e.target === el && next(e);
      });
    if (isKeyEvent(event) || isClickEvent(event)) {
      handler4 = wrapHandler(handler4, (next, e) => {
        if (isListeningForASpecificKeyThatHasntBeenPressed(e, modifiers)) {
          return;
        }
        next(e);
      });
    }
    listenerTarget.addEventListener(event, handler4, options);
    return () => {
      listenerTarget.removeEventListener(event, handler4, options);
    };
  }
  function dotSyntax(subject) {
    return subject.replace(/-/g, ".");
  }
  function camelCase2(subject) {
    return subject.toLowerCase().replace(/-(\w)/g, (match2, char) => char.toUpperCase());
  }
  function isNumeric(subject) {
    return !Array.isArray(subject) && !isNaN(subject);
  }
  function kebabCase2(subject) {
    if ([" ", "_"].includes(
      subject
    ))
      return subject;
    return subject.replace(/([a-z])([A-Z])/g, "$1-$2").replace(/[_\s]/, "-").toLowerCase();
  }
  function isKeyEvent(event) {
    return ["keydown", "keyup"].includes(event);
  }
  function isClickEvent(event) {
    return ["contextmenu", "click", "mouse"].some((i) => event.includes(i));
  }
  function isListeningForASpecificKeyThatHasntBeenPressed(e, modifiers) {
    let keyModifiers = modifiers.filter((i) => {
      return !["window", "document", "prevent", "stop", "once", "capture", "self", "away", "outside", "passive", "preserve-scroll"].includes(i);
    });
    if (keyModifiers.includes("debounce")) {
      let debounceIndex = keyModifiers.indexOf("debounce");
      keyModifiers.splice(debounceIndex, isNumeric((keyModifiers[debounceIndex + 1] || "invalid-wait").split("ms")[0]) ? 2 : 1);
    }
    if (keyModifiers.includes("throttle")) {
      let debounceIndex = keyModifiers.indexOf("throttle");
      keyModifiers.splice(debounceIndex, isNumeric((keyModifiers[debounceIndex + 1] || "invalid-wait").split("ms")[0]) ? 2 : 1);
    }
    if (keyModifiers.length === 0)
      return false;
    if (keyModifiers.length === 1 && keyToModifiers(e.key).includes(keyModifiers[0]))
      return false;
    const systemKeyModifiers = ["ctrl", "shift", "alt", "meta", "cmd", "super"];
    const selectedSystemKeyModifiers = systemKeyModifiers.filter((modifier) => keyModifiers.includes(modifier));
    keyModifiers = keyModifiers.filter((i) => !selectedSystemKeyModifiers.includes(i));
    if (selectedSystemKeyModifiers.length > 0) {
      const activelyPressedKeyModifiers = selectedSystemKeyModifiers.filter((modifier) => {
        if (modifier === "cmd" || modifier === "super")
          modifier = "meta";
        return e[`${modifier}Key`];
      });
      if (activelyPressedKeyModifiers.length === selectedSystemKeyModifiers.length) {
        if (isClickEvent(e.type))
          return false;
        if (keyToModifiers(e.key).includes(keyModifiers[0]))
          return false;
      }
    }
    return true;
  }
  function keyToModifiers(key) {
    if (!key)
      return [];
    key = kebabCase2(key);
    let modifierToKeyMap = {
      "ctrl": "control",
      "slash": "/",
      "space": " ",
      "spacebar": " ",
      "cmd": "meta",
      "esc": "escape",
      "up": "arrow-up",
      "down": "arrow-down",
      "left": "arrow-left",
      "right": "arrow-right",
      "period": ".",
      "comma": ",",
      "equal": "=",
      "minus": "-",
      "underscore": "_"
    };
    modifierToKeyMap[key] = key;
    return Object.keys(modifierToKeyMap).map((modifier) => {
      if (modifierToKeyMap[modifier] === key)
        return modifier;
    }).filter((modifier) => modifier);
  }
  directive("model", (el, { modifiers, expression }, { effect: effect3, cleanup: cleanup2 }) => {
    let scopeTarget = el;
    if (modifiers.includes("parent")) {
      scopeTarget = el.parentNode;
    }
    let evaluateGet = evaluateLater(scopeTarget, expression);
    let evaluateSet;
    if (typeof expression === "string") {
      evaluateSet = evaluateLater(scopeTarget, `${expression} = __placeholder`);
    } else if (typeof expression === "function" && typeof expression() === "string") {
      evaluateSet = evaluateLater(scopeTarget, `${expression()} = __placeholder`);
    } else {
      evaluateSet = () => {
      };
    }
    let getValue2 = () => {
      let result;
      evaluateGet((value) => result = value);
      return isGetterSetter(result) ? result.get() : result;
    };
    let setValue = (value) => {
      let result;
      evaluateGet((value2) => result = value2);
      if (isGetterSetter(result)) {
        result.set(value);
      } else {
        evaluateSet(() => {
        }, {
          scope: { "__placeholder": value }
        });
      }
    };
    if (typeof expression === "string" && el.type === "radio") {
      mutateDom(() => {
        if (!el.hasAttribute("name"))
          el.setAttribute("name", expression);
      });
    }
    let event = el.tagName.toLowerCase() === "select" || ["checkbox", "radio"].includes(el.type) || modifiers.includes("lazy") ? "change" : "input";
    let removeListener = isCloning ? () => {
    } : on(el, event, modifiers, (e) => {
      setValue(getInputValue(el, modifiers, e, getValue2()));
    });
    if (modifiers.includes("fill")) {
      if ([void 0, null, ""].includes(getValue2()) || isCheckbox(el) && Array.isArray(getValue2()) || el.tagName.toLowerCase() === "select" && el.multiple) {
        setValue(
          getInputValue(el, modifiers, { target: el }, getValue2())
        );
      }
    }
    if (!el._x_removeModelListeners)
      el._x_removeModelListeners = {};
    el._x_removeModelListeners["default"] = removeListener;
    cleanup2(() => el._x_removeModelListeners["default"]());
    if (el.form) {
      let removeResetListener = on(el.form, "reset", [], (e) => {
        nextTick(() => el._x_model && el._x_model.set(getInputValue(el, modifiers, { target: el }, getValue2())));
      });
      cleanup2(() => removeResetListener());
    }
    el._x_model = {
      get() {
        return getValue2();
      },
      set(value) {
        setValue(value);
      }
    };
    el._x_forceModelUpdate = (value) => {
      if (value === void 0 && typeof expression === "string" && expression.match(/\./))
        value = "";
      window.fromModel = true;
      mutateDom(() => bind2(el, "value", value));
      delete window.fromModel;
    };
    effect3(() => {
      let value = getValue2();
      if (modifiers.includes("unintrusive") && document.activeElement.isSameNode(el))
        return;
      el._x_forceModelUpdate(value);
    });
  });
  function getInputValue(el, modifiers, event, currentValue) {
    return mutateDom(() => {
      if (event instanceof CustomEvent && event.detail !== void 0)
        return event.detail !== null && event.detail !== void 0 ? event.detail : event.target.value;
      else if (isCheckbox(el)) {
        if (Array.isArray(currentValue)) {
          let newValue = null;
          if (modifiers.includes("number")) {
            newValue = safeParseNumber(event.target.value);
          } else if (modifiers.includes("boolean")) {
            newValue = safeParseBoolean(event.target.value);
          } else {
            newValue = event.target.value;
          }
          return event.target.checked ? currentValue.includes(newValue) ? currentValue : currentValue.concat([newValue]) : currentValue.filter((el2) => !checkedAttrLooseCompare2(el2, newValue));
        } else {
          return event.target.checked;
        }
      } else if (el.tagName.toLowerCase() === "select" && el.multiple) {
        if (modifiers.includes("number")) {
          return Array.from(event.target.selectedOptions).map((option) => {
            let rawValue = option.value || option.text;
            return safeParseNumber(rawValue);
          });
        } else if (modifiers.includes("boolean")) {
          return Array.from(event.target.selectedOptions).map((option) => {
            let rawValue = option.value || option.text;
            return safeParseBoolean(rawValue);
          });
        }
        return Array.from(event.target.selectedOptions).map((option) => {
          return option.value || option.text;
        });
      } else {
        let newValue;
        if (isRadio(el)) {
          if (event.target.checked) {
            newValue = event.target.value;
          } else {
            newValue = currentValue;
          }
        } else {
          newValue = event.target.value;
        }
        if (modifiers.includes("number")) {
          return safeParseNumber(newValue);
        } else if (modifiers.includes("boolean")) {
          return safeParseBoolean(newValue);
        } else if (modifiers.includes("trim")) {
          return newValue.trim();
        } else {
          return newValue;
        }
      }
    });
  }
  function safeParseNumber(rawValue) {
    let number = rawValue ? parseFloat(rawValue) : null;
    return isNumeric2(number) ? number : rawValue;
  }
  function checkedAttrLooseCompare2(valueA, valueB) {
    return valueA == valueB;
  }
  function isNumeric2(subject) {
    return !Array.isArray(subject) && !isNaN(subject);
  }
  function isGetterSetter(value) {
    return value !== null && typeof value === "object" && typeof value.get === "function" && typeof value.set === "function";
  }
  directive("cloak", (el) => queueMicrotask(() => mutateDom(() => el.removeAttribute(prefix("cloak")))));
  addInitSelector(() => `[${prefix("init")}]`);
  directive("init", skipDuringClone((el, { expression }, { evaluate: evaluate2 }) => {
    if (typeof expression === "string") {
      return !!expression.trim() && evaluate2(expression, {}, false);
    }
    return evaluate2(expression, {}, false);
  }));
  directive("text", (el, { expression }, { effect: effect3, evaluateLater: evaluateLater2 }) => {
    let evaluate2 = evaluateLater2(expression);
    effect3(() => {
      evaluate2((value) => {
        mutateDom(() => {
          el.textContent = value;
        });
      });
    });
  });
  directive("html", (el, { expression }, { effect: effect3, evaluateLater: evaluateLater2 }) => {
    let evaluate2 = evaluateLater2(expression);
    effect3(() => {
      evaluate2((value) => {
        mutateDom(() => {
          el.innerHTML = value;
          el._x_ignoreSelf = true;
          initTree(el);
          delete el._x_ignoreSelf;
        });
      });
    });
  });
  mapAttributes(startingWith(":", into(prefix("bind:"))));
  var handler2 = (el, { value, modifiers, expression, original }, { effect: effect3, cleanup: cleanup2 }) => {
    if (!value) {
      let bindingProviders = {};
      injectBindingProviders(bindingProviders);
      let getBindings = evaluateLater(el, expression);
      getBindings((bindings) => {
        applyBindingsObject(el, bindings, original);
      }, { scope: bindingProviders });
      return;
    }
    if (value === "key")
      return storeKeyForXFor(el, expression);
    if (el._x_inlineBindings && el._x_inlineBindings[value] && el._x_inlineBindings[value].extract) {
      return;
    }
    let evaluate2 = evaluateLater(el, expression);
    effect3(() => evaluate2((result) => {
      if (result === void 0 && typeof expression === "string" && expression.match(/\./)) {
        result = "";
      }
      mutateDom(() => bind2(el, value, result, modifiers));
    }));
    cleanup2(() => {
      el._x_undoAddedClasses && el._x_undoAddedClasses();
      el._x_undoAddedStyles && el._x_undoAddedStyles();
    });
  };
  handler2.inline = (el, { value, modifiers, expression }) => {
    if (!value)
      return;
    if (!el._x_inlineBindings)
      el._x_inlineBindings = {};
    el._x_inlineBindings[value] = { expression, extract: false };
  };
  directive("bind", handler2);
  function storeKeyForXFor(el, expression) {
    el._x_keyExpression = expression;
  }
  addRootSelector(() => `[${prefix("data")}]`);
  directive("data", (el, { expression }, { cleanup: cleanup2 }) => {
    if (shouldSkipRegisteringDataDuringClone(el))
      return;
    expression = expression === "" ? "{}" : expression;
    let magicContext = {};
    injectMagics(magicContext, el);
    let dataProviderContext = {};
    injectDataProviders(dataProviderContext, magicContext);
    let data2 = evaluate(el, expression, { scope: dataProviderContext });
    if (data2 === void 0 || data2 === true)
      data2 = {};
    injectMagics(data2, el);
    let reactiveData = reactive(data2);
    initInterceptors(reactiveData);
    let undo = addScopeToNode(el, reactiveData);
    reactiveData["init"] && evaluate(el, reactiveData["init"]);
    cleanup2(() => {
      reactiveData["destroy"] && evaluate(el, reactiveData["destroy"]);
      undo();
    });
  });
  interceptClone((from, to) => {
    if (from._x_dataStack) {
      to._x_dataStack = from._x_dataStack;
      to.setAttribute("data-has-alpine-state", true);
    }
  });
  function shouldSkipRegisteringDataDuringClone(el) {
    if (!isCloning)
      return false;
    if (isCloningLegacy)
      return true;
    return el.hasAttribute("data-has-alpine-state");
  }
  directive("show", (el, { modifiers, expression }, { effect: effect3 }) => {
    let evaluate2 = evaluateLater(el, expression);
    if (!el._x_doHide)
      el._x_doHide = () => {
        mutateDom(() => {
          el.style.setProperty("display", "none", modifiers.includes("important") ? "important" : void 0);
        });
      };
    if (!el._x_doShow)
      el._x_doShow = () => {
        mutateDom(() => {
          if (el.style.length === 1 && el.style.display === "none") {
            el.removeAttribute("style");
          } else {
            el.style.removeProperty("display");
          }
        });
      };
    let hide = () => {
      el._x_doHide();
      el._x_isShown = false;
    };
    let show = () => {
      el._x_doShow();
      el._x_isShown = true;
    };
    let clickAwayCompatibleShow = () => setTimeout(show);
    let toggle = once(
      (value) => value ? show() : hide(),
      (value) => {
        if (typeof el._x_toggleAndCascadeWithTransitions === "function") {
          el._x_toggleAndCascadeWithTransitions(el, value, show, hide);
        } else {
          value ? clickAwayCompatibleShow() : hide();
        }
      }
    );
    let oldValue;
    let firstTime = true;
    effect3(() => evaluate2((value) => {
      if (!firstTime && value === oldValue)
        return;
      if (modifiers.includes("immediate"))
        value ? clickAwayCompatibleShow() : hide();
      toggle(value);
      oldValue = value;
      firstTime = false;
    }));
  });
  directive("for", (el, { expression }, { effect: effect3, cleanup: cleanup2 }) => {
    let iteratorNames = parseForExpression(expression);
    let evaluateItems = evaluateLater(el, iteratorNames.items);
    let evaluateKey = evaluateLater(
      el,
      // the x-bind:key expression is stored for our use instead of evaluated.
      el._x_keyExpression || "index"
    );
    el._x_prevKeys = [];
    el._x_lookup = {};
    effect3(() => loop(el, iteratorNames, evaluateItems, evaluateKey));
    cleanup2(() => {
      Object.values(el._x_lookup).forEach((el2) => mutateDom(
        () => {
          destroyTree(el2);
          el2.remove();
        }
      ));
      delete el._x_prevKeys;
      delete el._x_lookup;
    });
  });
  function loop(el, iteratorNames, evaluateItems, evaluateKey) {
    let isObject22 = (i) => typeof i === "object" && !Array.isArray(i);
    let templateEl = el;
    evaluateItems((items) => {
      if (isNumeric3(items) && items >= 0) {
        items = Array.from(Array(items).keys(), (i) => i + 1);
      }
      if (items === void 0)
        items = [];
      let lookup = el._x_lookup;
      let prevKeys = el._x_prevKeys;
      let scopes = [];
      let keys2 = [];
      if (isObject22(items)) {
        items = Object.entries(items).map(([key, value]) => {
          let scope2 = getIterationScopeVariables(iteratorNames, value, key, items);
          evaluateKey((value2) => {
            if (keys2.includes(value2))
              warn("Duplicate key on x-for", el);
            keys2.push(value2);
          }, { scope: { index: key, ...scope2 } });
          scopes.push(scope2);
        });
      } else {
        for (let i = 0; i < items.length; i++) {
          let scope2 = getIterationScopeVariables(iteratorNames, items[i], i, items);
          evaluateKey((value) => {
            if (keys2.includes(value))
              warn("Duplicate key on x-for", el);
            keys2.push(value);
          }, { scope: { index: i, ...scope2 } });
          scopes.push(scope2);
        }
      }
      let adds = [];
      let moves = [];
      let removes = [];
      let sames = [];
      for (let i = 0; i < prevKeys.length; i++) {
        let key = prevKeys[i];
        if (keys2.indexOf(key) === -1)
          removes.push(key);
      }
      prevKeys = prevKeys.filter((key) => !removes.includes(key));
      let lastKey = "template";
      for (let i = 0; i < keys2.length; i++) {
        let key = keys2[i];
        let prevIndex = prevKeys.indexOf(key);
        if (prevIndex === -1) {
          prevKeys.splice(i, 0, key);
          adds.push([lastKey, i]);
        } else if (prevIndex !== i) {
          let keyInSpot = prevKeys.splice(i, 1)[0];
          let keyForSpot = prevKeys.splice(prevIndex - 1, 1)[0];
          prevKeys.splice(i, 0, keyForSpot);
          prevKeys.splice(prevIndex, 0, keyInSpot);
          moves.push([keyInSpot, keyForSpot]);
        } else {
          sames.push(key);
        }
        lastKey = key;
      }
      for (let i = 0; i < removes.length; i++) {
        let key = removes[i];
        if (!(key in lookup))
          continue;
        mutateDom(() => {
          destroyTree(lookup[key]);
          lookup[key].remove();
        });
        delete lookup[key];
      }
      for (let i = 0; i < moves.length; i++) {
        let [keyInSpot, keyForSpot] = moves[i];
        let elInSpot = lookup[keyInSpot];
        let elForSpot = lookup[keyForSpot];
        let marker = document.createElement("div");
        mutateDom(() => {
          if (!elForSpot)
            warn(`x-for ":key" is undefined or invalid`, templateEl, keyForSpot, lookup);
          elForSpot.after(marker);
          elInSpot.after(elForSpot);
          elForSpot._x_currentIfEl && elForSpot.after(elForSpot._x_currentIfEl);
          marker.before(elInSpot);
          elInSpot._x_currentIfEl && elInSpot.after(elInSpot._x_currentIfEl);
          marker.remove();
        });
        elForSpot._x_refreshXForScope(scopes[keys2.indexOf(keyForSpot)]);
      }
      for (let i = 0; i < adds.length; i++) {
        let [lastKey2, index] = adds[i];
        let lastEl = lastKey2 === "template" ? templateEl : lookup[lastKey2];
        if (lastEl._x_currentIfEl)
          lastEl = lastEl._x_currentIfEl;
        let scope2 = scopes[index];
        let key = keys2[index];
        let clone2 = document.importNode(templateEl.content, true).firstElementChild;
        let reactiveScope = reactive(scope2);
        addScopeToNode(clone2, reactiveScope, templateEl);
        clone2._x_refreshXForScope = (newScope) => {
          Object.entries(newScope).forEach(([key2, value]) => {
            reactiveScope[key2] = value;
          });
        };
        mutateDom(() => {
          lastEl.after(clone2);
          skipDuringClone(() => initTree(clone2))();
        });
        if (typeof key === "object") {
          warn("x-for key cannot be an object, it must be a string or an integer", templateEl);
        }
        lookup[key] = clone2;
      }
      for (let i = 0; i < sames.length; i++) {
        lookup[sames[i]]._x_refreshXForScope(scopes[keys2.indexOf(sames[i])]);
      }
      templateEl._x_prevKeys = keys2;
    });
  }
  function parseForExpression(expression) {
    let forIteratorRE = /,([^,\}\]]*)(?:,([^,\}\]]*))?$/;
    let stripParensRE = /^\s*\(|\)\s*$/g;
    let forAliasRE = /([\s\S]*?)\s+(?:in|of)\s+([\s\S]*)/;
    let inMatch = expression.match(forAliasRE);
    if (!inMatch)
      return;
    let res = {};
    res.items = inMatch[2].trim();
    let item = inMatch[1].replace(stripParensRE, "").trim();
    let iteratorMatch = item.match(forIteratorRE);
    if (iteratorMatch) {
      res.item = item.replace(forIteratorRE, "").trim();
      res.index = iteratorMatch[1].trim();
      if (iteratorMatch[2]) {
        res.collection = iteratorMatch[2].trim();
      }
    } else {
      res.item = item;
    }
    return res;
  }
  function getIterationScopeVariables(iteratorNames, item, index, items) {
    let scopeVariables = {};
    if (/^\[.*\]$/.test(iteratorNames.item) && Array.isArray(item)) {
      let names = iteratorNames.item.replace("[", "").replace("]", "").split(",").map((i) => i.trim());
      names.forEach((name, i) => {
        scopeVariables[name] = item[i];
      });
    } else if (/^\{.*\}$/.test(iteratorNames.item) && !Array.isArray(item) && typeof item === "object") {
      let names = iteratorNames.item.replace("{", "").replace("}", "").split(",").map((i) => i.trim());
      names.forEach((name) => {
        scopeVariables[name] = item[name];
      });
    } else {
      scopeVariables[iteratorNames.item] = item;
    }
    if (iteratorNames.index)
      scopeVariables[iteratorNames.index] = index;
    if (iteratorNames.collection)
      scopeVariables[iteratorNames.collection] = items;
    return scopeVariables;
  }
  function isNumeric3(subject) {
    return !Array.isArray(subject) && !isNaN(subject);
  }
  function handler3() {
  }
  handler3.inline = (el, { expression }, { cleanup: cleanup2 }) => {
    let root2 = closestRoot(el);
    if (!root2._x_refs)
      root2._x_refs = {};
    root2._x_refs[expression] = el;
    cleanup2(() => delete root2._x_refs[expression]);
  };
  directive("ref", handler3);
  directive("if", (el, { expression }, { effect: effect3, cleanup: cleanup2 }) => {
    if (el.tagName.toLowerCase() !== "template")
      warn("x-if can only be used on a <template> tag", el);
    let evaluate2 = evaluateLater(el, expression);
    let show = () => {
      if (el._x_currentIfEl)
        return el._x_currentIfEl;
      let clone2 = el.content.cloneNode(true).firstElementChild;
      addScopeToNode(clone2, {}, el);
      mutateDom(() => {
        el.after(clone2);
        skipDuringClone(() => initTree(clone2))();
      });
      el._x_currentIfEl = clone2;
      el._x_undoIf = () => {
        mutateDom(() => {
          destroyTree(clone2);
          clone2.remove();
        });
        delete el._x_currentIfEl;
      };
      return clone2;
    };
    let hide = () => {
      if (!el._x_undoIf)
        return;
      el._x_undoIf();
      delete el._x_undoIf;
    };
    effect3(() => evaluate2((value) => {
      value ? show() : hide();
    }));
    cleanup2(() => el._x_undoIf && el._x_undoIf());
  });
  directive("id", (el, { expression }, { evaluate: evaluate2 }) => {
    let names = evaluate2(expression);
    names.forEach((name) => setIdRoot(el, name));
  });
  interceptClone((from, to) => {
    if (from._x_ids) {
      to._x_ids = from._x_ids;
    }
  });
  mapAttributes(startingWith("@", into(prefix("on:"))));
  directive("on", skipDuringClone((el, { value, modifiers, expression }, { cleanup: cleanup2 }) => {
    let evaluate2 = expression ? evaluateLater(el, expression) : () => {
    };
    if (el.tagName.toLowerCase() === "template") {
      if (!el._x_forwardEvents)
        el._x_forwardEvents = [];
      if (!el._x_forwardEvents.includes(value))
        el._x_forwardEvents.push(value);
    }
    let removeListener = on(el, value, modifiers, (e) => {
      evaluate2(() => {
      }, { scope: { "$event": e }, params: [e] });
    });
    cleanup2(() => removeListener());
  }));
  warnMissingPluginDirective("Collapse", "collapse", "collapse");
  warnMissingPluginDirective("Intersect", "intersect", "intersect");
  warnMissingPluginDirective("Focus", "trap", "focus");
  warnMissingPluginDirective("Mask", "mask", "mask");
  function warnMissingPluginDirective(name, directiveName, slug) {
    directive(directiveName, (el) => warn(`You can't use [x-${directiveName}] without first installing the "${name}" plugin here: https://alpinejs.dev/plugins/${slug}`, el));
  }
  alpine_default.setEvaluator(normalEvaluator);
  alpine_default.setReactivityEngine({ reactive: reactive2, effect: effect2, release: stop, raw: toRaw });
  var src_default = alpine_default;
  var module_default = src_default;

  // resources/js/comision-etapa-form.js
  function comisionEtapaFormulario() {
    return {
      guardando: false,
      fotos: [],
      erroresFotos: [],
      siguienteFotoId: 1,
      agregarFotos(event) {
        this.erroresFotos = [];
        const permitidos = ["image/jpeg", "image/png", "image/webp"];
        for (const archivo of Array.from(event.target.files || [])) {
          if (!permitidos.includes(archivo.type) || archivo.size === 0 || archivo.size > 8 * 1024 * 1024) {
            this.erroresFotos.push(`No se agreg\xF3 ${archivo.name}: usa JPG, PNG o WebP de hasta 8 MB.`);
            continue;
          }
          if (this.fotos.some((foto) => foto.archivo.name === archivo.name && foto.archivo.size === archivo.size && foto.archivo.lastModified === archivo.lastModified)) {
            continue;
          }
          this.fotos.push({ id: this.siguienteFotoId++, archivo, url: URL.createObjectURL(archivo) });
        }
        this.sincronizarFotos();
      },
      quitarFoto(id) {
        const foto = this.fotos.find((item) => item.id === id);
        if (!foto) return;
        URL.revokeObjectURL(foto.url);
        this.fotos = this.fotos.filter((item) => item.id !== id);
        this.sincronizarFotos();
      },
      sincronizarFotos() {
        const archivos = new DataTransfer();
        this.fotos.forEach((foto) => archivos.items.add(foto.archivo));
        this.$refs.fotosEtapa.files = archivos.files;
      },
      enviar(event) {
        if (this.guardando || event.defaultPrevented) {
          event.preventDefault();
          return;
        }
        this.guardando = true;
        window.showGlobalSubmitLoader?.(event.currentTarget.dataset.loadingMessage || "Guardando etapa y fotograf\xEDas\u2026");
      },
      destroy() {
        this.fotos.forEach((foto) => URL.revokeObjectURL(foto.url));
      }
    };
  }

  // resources/js/comision-alta-form.js
  function comisionAltaFormulario() {
    const evidencias = comisionEtapaFormulario();
    return {
      ...evidencias,
      buscarPersonal: "",
      inicio: "",
      fin: "",
      init() {
        this.$nextTick(() => {
          this.cargarPila(false);
          this.actualizarEstado();
        });
      },
      cargarPila(reemplazar = false) {
        const opcion = this.$refs.altaPila.selectedOptions[0];
        if (!opcion?.value) return;
        const valores = [
          [this.$refs.altaDiametro, opcion.dataset.diametro],
          [this.$refs.altaProfundidad, opcion.dataset.profundidad],
          [this.$refs.altaMetros, opcion.dataset.profundidad]
        ];
        valores.forEach(([input, valor]) => {
          if (reemplazar || input.value === "") input.value = valor || "";
        });
      },
      actualizarEstado() {
        this.inicio = this.$refs.altaInicio.value;
        this.fin = this.$refs.altaFin.value;
      },
      coincidePersonal(texto) {
        const normalizar = (valor) => valor.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLocaleLowerCase().trim();
        return normalizar(texto).includes(normalizar(this.buscarPersonal));
      },
      get estadoPerforacion() {
        if (!this.inicio) return "Sin iniciar";
        return this.fin ? "Perforaci\xF3n completada" : "Perforaci\xF3n en proceso";
      }
    };
  }

  // resources/js/app.js
  window.Alpine = module_default;
  module_default.data("comisionEtapaFormulario", comisionEtapaFormulario);
  module_default.data("comisionAltaFormulario", comisionAltaFormulario);
  module_default.magic("iniciarNotaEjecucion", () => async (...argumentos) => {
    const { iniciarEditorNotaEjecucion: iniciarEditorNotaEjecucion2 } = await Promise.resolve().then(() => (init_presupuesto_nota_ejecucion(), presupuesto_nota_ejecucion_exports));
    iniciarEditorNotaEjecucion2(...argumentos);
  });
  module_default.start();
  function showGlobalSubmitLoader(message = "Procesando...") {
    let overlay = document.getElementById("global-submit-loader");
    if (!overlay) {
      overlay = document.createElement("div");
      overlay.id = "global-submit-loader";
      overlay.setAttribute("role", "status");
      overlay.className = "fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/55 px-4";
      overlay.innerHTML = `
            <div class="w-full max-w-sm rounded-lg bg-white p-6 text-center shadow-xl">
                <div class="mx-auto h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-[#0B265A]"></div>
                <div class="mt-4 text-base font-semibold text-slate-900" data-loader-message>Procesando...</div>
                <div class="mt-1 text-sm text-slate-500">Espera un momento.</div>
            </div>
        `;
      document.body.appendChild(overlay);
    }
    const text = overlay.querySelector("[data-loader-message]");
    if (text) text.textContent = message;
    overlay.classList.remove("hidden");
    overlay.classList.add("flex");
  }
  function hideGlobalSubmitLoader() {
    const overlay = document.getElementById("global-submit-loader");
    if (!overlay) return;
    overlay.classList.add("hidden");
    overlay.classList.remove("flex");
    const buttons = document.querySelectorAll('button[type="submit"], button:not([type])');
    buttons.forEach((button) => {
      button.disabled = false;
      button.classList.remove("opacity-70", "cursor-not-allowed");
    });
  }
  function isModifiedNavigationClick(event) {
    return event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;
  }
  function shouldShowNavigationLoader(link) {
    if (!(link instanceof HTMLAnchorElement)) return false;
    if (link.closest('[data-no-loading="true"], [data-no-loader="true"]')) return false;
    if (link.hasAttribute("download")) return false;
    if (link.target && link.target !== "_self") return false;
    const rawHref = link.getAttribute("href") || "";
    const trimmedHref = rawHref.trim();
    if (!trimmedHref || trimmedHref === "#") return false;
    if (trimmedHref.startsWith("#")) return false;
    if (/^(javascript:|mailto:|tel:|sms:)/i.test(trimmedHref)) return false;
    let url;
    try {
      url = new URL(trimmedHref, window.location.href);
    } catch (_) {
      return false;
    }
    if (url.origin !== window.location.origin) return false;
    const current = new URL(window.location.href);
    const samePage = url.pathname === current.pathname && url.search === current.search;
    if (samePage && url.hash && url.hash !== current.hash) return false;
    if (samePage && url.hash === current.hash) return false;
    return true;
  }
  var globalNavigationLoading = false;
  var globalNavigationTimeout = null;
  function showGlobalNavigationLoader(message = "Cargando pagina...") {
    showGlobalSubmitLoader(message);
  }
  window.showGlobalSubmitLoader = showGlobalSubmitLoader;
  window.hideGlobalSubmitLoader = hideGlobalSubmitLoader;
  window.showGlobalNavigationLoader = showGlobalNavigationLoader;
  function formatFileSize(bytes) {
    if (!Number.isFinite(bytes)) return "";
    const mb = bytes / (1024 * 1024);
    return `${mb.toFixed(mb >= 10 ? 1 : 2)} MB`;
  }
  function setFileValidationMessage(input, message = "") {
    const errorId = input.dataset.fileError;
    if (!errorId) return;
    const target = document.getElementById(errorId);
    if (!target) return;
    target.textContent = message;
    target.classList.toggle("hidden", message === "");
  }
  function validateSizedFileInput(input) {
    const maxMb = Number(input.dataset.maxFileMb);
    if (!maxMb || !input.files || input.files.length === 0) {
      setFileValidationMessage(input);
      return true;
    }
    const maxBytes = maxMb * 1024 * 1024;
    const invalidFile = Array.from(input.files).find((file) => file.size > maxBytes);
    if (!invalidFile) {
      setFileValidationMessage(input);
      return true;
    }
    setFileValidationMessage(
      input,
      `El archivo "${invalidFile.name}" pesa ${formatFileSize(invalidFile.size)}. El maximo permitido es ${maxMb} MB.`
    );
    return false;
  }
  document.addEventListener("change", (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== "file") return;
    if (!input.dataset.maxFileMb) return;
    validateSizedFileInput(input);
  });
  document.addEventListener("submit", (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const fileInputs = Array.from(form.querySelectorAll('input[type="file"][data-max-file-mb]'));
    const invalidInput = fileInputs.find((input) => !validateSizedFileInput(input));
    if (invalidInput) {
      event.preventDefault();
      hideGlobalSubmitLoader();
      invalidInput.scrollIntoView({ behavior: "smooth", block: "center" });
      invalidInput.focus();
    }
  });
  window.addEventListener("pageshow", () => {
    globalNavigationLoading = false;
    if (globalNavigationTimeout) {
      window.clearTimeout(globalNavigationTimeout);
      globalNavigationTimeout = null;
    }
    hideGlobalSubmitLoader();
  });
  document.addEventListener("click", (event) => {
    if (isModifiedNavigationClick(event)) return;
    const link = event.target instanceof Element ? event.target.closest("a[href]") : null;
    if (!shouldShowNavigationLoader(link)) return;
    if (globalNavigationLoading) {
      event.preventDefault();
      event.stopImmediatePropagation();
      return;
    }
    event.preventDefault();
    event.stopImmediatePropagation();
    globalNavigationLoading = true;
    const message = link.dataset.loadingMessage || "Cargando pagina...";
    showGlobalNavigationLoader(message);
    if (globalNavigationTimeout) {
      window.clearTimeout(globalNavigationTimeout);
    }
    globalNavigationTimeout = window.setTimeout(() => {
      if (!globalNavigationLoading) return;
      globalNavigationLoading = false;
      hideGlobalSubmitLoader();
    }, 1e4);
    window.setTimeout(() => {
      window.location.assign(link.href);
    }, 30);
  });
  document.addEventListener("submit", (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.dataset.noLoading === "true") return;
    if ((form.getAttribute("method") || "GET").toUpperCase() === "GET") return;
    if (form.target && form.target !== "_self") return;
    window.setTimeout(() => {
      if (event.defaultPrevented) return;
      const message = form.dataset.loadingMessage || "Procesando solicitud...";
      showGlobalSubmitLoader(message);
      form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
        button.disabled = true;
        button.classList.add("opacity-70", "cursor-not-allowed");
      });
    }, 0);
  });
})();
/*! Bundled license information:

lodash-es/lodash.js:
  (**
   * @license
   * Lodash (Custom Build) <https://lodash.com/>
   * Build: `lodash modularize exports="es" --repo lodash/lodash#4.18.1 -o ./`
   * Copyright OpenJS Foundation and other contributors <https://openjsf.org/>
   * Released under MIT license <https://lodash.com/license>
   * Based on Underscore.js 1.8.3 <http://underscorejs.org/LICENSE>
   * Copyright Jeremy Ashkenas, DocumentCloud and Investigative Reporters & Editors
   *)
*/
