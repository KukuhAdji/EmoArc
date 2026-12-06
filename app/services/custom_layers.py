import os
from pathlib import Path

# Matikan oneDNN thread spinning di Windows CPU (percepatan ~250x: 14.8s -> 57ms per frame!)
_FASTAPI_ROOT = Path(__file__).resolve().parent.parent.parent
os.environ["TF_ENABLE_ONEDNN_OPTS"] = "0"
os.environ.setdefault("KERAS_HOME", str(_FASTAPI_ROOT / ".keras_home"))
os.environ.setdefault("TF_CPP_MIN_LOG_LEVEL", "2")

import keras
import tensorflow as tf


@keras.saving.register_keras_serializable(package="ArcFaceFER")
class SubCenterArcFaceLayer(keras.layers.Layer):
    """
    Custom Sub-Center ArcFace Cosine Head (K=3 sub-centers per kelas, 7 kelas emosi)
    sesuai pelatihan notebook Healthy_HighAcc_ArcFace_ResNet50_v7.
    """

    def __init__(self, num_classes: int = 7, sub_centers: int = 3, regularizer_l2: float = 4e-4, **kwargs):
        super().__init__(**kwargs)
        self.num_classes = int(num_classes)
        self.sub_centers = int(sub_centers)
        self.regularizer_l2 = float(regularizer_l2)

    def build(self, input_shape):
        in_features = int(input_shape[-1])
        self.W = self.add_weight(
            name="arcface_subcenter_W",
            shape=(in_features, self.num_classes * self.sub_centers),
            initializer="glorot_uniform",
            regularizer=keras.regularizers.L2(self.regularizer_l2),
            trainable=True,
        )
        super().build(input_shape)

    def call(self, inputs):
        x_norm = tf.math.l2_normalize(inputs, axis=-1)
        w_norm = tf.math.l2_normalize(self.W, axis=0)
        cosine_all = tf.matmul(x_norm, w_norm)
        cosine_sub = tf.reshape(cosine_all, (-1, self.num_classes, self.sub_centers))
        return tf.reduce_max(cosine_sub, axis=-1)

    def get_config(self):
        cfg = super().get_config()
        cfg.update(
            {
                "num_classes": self.num_classes,
                "sub_centers": self.sub_centers,
                "regularizer_l2": self.regularizer_l2,
            }
        )
        return cfg


@keras.saving.register_keras_serializable(package="ArcFaceFER")
class ArcFaceScaleSoftmax(keras.layers.Layer):
    """
    Temperature/Margin Scale Softmax layer (s=14.0) untuk mengubah skor kosinus ArcFace
    menjadi distribusi probabilitas 7 kelas emosi terkalibrasi.
    """

    def __init__(self, scale: float = 14.0, **kwargs):
        super().__init__(**kwargs)
        self.scale = float(scale)

    def call(self, inputs):
        return tf.nn.softmax(inputs * self.scale, axis=-1)

    def get_config(self):
        cfg = super().get_config()
        cfg.update({"scale": self.scale})
        return cfg
